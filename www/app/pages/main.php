<?php

namespace App\Pages;

use App\Helper as H;
use App\System;
use Zippy\Html\DataList\ArrayDataSource;
use Zippy\Html\DataList\DataView;
use Zippy\Html\DataList\Paginator;
use Zippy\Html\Label;
use Zippy\Html\Link\ClickLink;
use App\Entity\Stock;
use App\Entity\Item;
use App\Entity\Doc\Document;
use App\DataItem;
use App\Util;

/**
 * Главная страница
 */
class Main extends Base
{
  

    public function __construct() {
        parent::__construct();
 
      
    }

    

    public function init() {
      $ret =[];
      $options = System::getOptions('common');
 
      $user = System::getUser();
      $conn =   \ZDB\DB::getConnect();
      
       
        $ret['allowed']   =  (($user->dashboard ==1 ) ||  ($user->rolename=='admins') );
        $ret['usesnumberdate']   =  $options['usesnumber']  == 2;
  
         
     
 
      return json_encode($ret, JSON_UNESCAPED_UNICODE);
       
    }
    public function info() {
      $ret =[];
      $options = System::getOptions('common');
 
      $user = System::getUser();
      $conn =   \ZDB\DB::getConnect();
      
    
        $br = '';
        $brf = '';
      

        $brids = \App\ACL::getBranchIDsConstraint();
        if (strlen($brids) > 0) {
            $br = " and branch_id in ({$brids}) ";
        }
        $cstr = \App\ACL::getStoreBranchConstraint();
        if (strlen($cstr) > 0) {
            $cstr = "    store_id in ({$cstr})  and   ";
        } 
        if (strlen($brids) > 0) {
            $brf = " and branch_id in ({$brids}) ";
        } 
        
         $sql = " select coalesce(count(*),0) as cnt  from  documents_view d where  meta_name in ('Order','ServiceAct')  
         {$br}   and d.state in (7,8,21,16)      ";

         $ret['biorders']  = $conn->GetOne($sql);

        $sql = " SELECT coalesce( SUM( qty * partion),0)  from store_stock where {$cstr} item_id in (select item_id from items where  disabled<>1) ";
        
                 
        $ret['biitemscnt']= H::fa($conn->GetOne($sql));
        
        $cust_acc_view = \App\Entity\CustAcc::get_acc_view()  ;
        
        //к оплате
        $sql = "SELECT COALESCE( SUM(   a.s_active - a.s_passive    ) ,0) AS d   FROM  {$cust_acc_view} a where  a.s_active > a.s_passive   ";
        $sum = doubleval($conn->GetOne($sql));
        $sql = "SELECT COALESCE( SUM(   a.b_active - a.b_passive    ) ,0) AS d   FROM {$cust_acc_view} a where  a.b_active > a.b_passive   ";
        $sum += doubleval($conn->GetOne($sql));
        $ret['bicredit'] = H::fa($sum);

        //ожидается  оплата
        $sql = "SELECT COALESCE( SUM( a.s_passive -  a.s_active      ) ,0) AS d   FROM {$cust_acc_view}  a where  a.s_active < a.s_passive   ";
        $sum = doubleval($conn->GetOne($sql));
        $sql = "SELECT COALESCE( SUM(  a.b_passive -  a.b_active      ) ,0) AS d   FROM {$cust_acc_view}  a where  a.b_active < a.b_passive   ";
        $sum += doubleval($conn->GetOne($sql));
        $ret['bidebet'] = H::fa($sum);


        $sql = "select coalesce(sum(amount),0)  from paylist_view where  paytype <=1000 and mf_id  in (select mf_id  from mfund where detail not like '%<beznal>1</beznal>%' {$brf})";

        $ret['binal']  = H::fa($conn->GetOne($sql));
        $sql = "select coalesce(sum(amount),0)  from paylist_view where  paytype <=1000 and mf_id  in (select mf_id  from mfund where detail like '%<beznal>1</beznal>%' {$brf})";
        $ret['bibeznal'] = H::fa($conn->GetOne($sql));

     
     
     
 
      return json_encode($ret, JSON_UNESCAPED_UNICODE);
       
    }
 
    public function loadraph($args) {
       $ret=[];
       $period= intval( $args[0]??3 );
       $conn =   \ZDB\DB::getConnect();
 
        $br = '';
        $brf = '';
        $brpay = '';
      

        $brids = \App\ACL::getBranchIDsConstraint();
        if (strlen($brids) > 0) {
            $br = " and branch_id in ({$brids}) ";
        }
        $cstr = \App\ACL::getStoreBranchConstraint();
        if (strlen($cstr) > 0) {
            $cstr = "    store_id in ({$cstr})  and   ";
        } 
        if (strlen($brids) > 0) {
            $brf = " and branch_id in ({$brids}) ";
        }
   
        $dt = new \App\DateTime();

        $to = $dt->startOfMonth()->getTimestamp();
        $dt = $dt->subMonth($period);
        $from = $dt->startOfMonth()->getTimestamp();

        $names = \App\Entity\IOState::getTypeList();
        if (strlen($brids) > 0) {

            $brpay = " and  document_id in(select  document_id from  documents where branch_id in ({$brids}) )";
        }   
   
   
        //структура  доходов  и расходов
        $dt = new \App\DateTime();

        $to = $dt->startOfMonth()->getTimestamp();
        $dt = $dt->subMonth($period);
        $from = $dt->startOfMonth()->getTimestamp();

        $names = \App\Entity\IOState::getTypeList();
        if (strlen($brids) > 0) {

            $brpay = " and  document_id in(select  document_id from  documents where branch_id in ({$brids}) )";
        }

        $sql = " 
         SELECT   iotype,coalesce(sum(amount),0) as am   FROM iostate_view 
             WHERE   
              iotype >= 50 and  iotype < 80    {$brpay}
              AND document_date  >= " . $conn->DBDate($from) . "
              AND  document_date  <= " . $conn->DBDate($to) . "
             GROUP BY  iotype order  by  iotype  
                         
        ";

        $rs = $conn->Execute($sql);


        $ps = [];
        $ps[]=["name","amount"] ;

        foreach ($rs as $row) {

            $ps[]=[$names[$row['iotype']]??'',abs(round($row['am']??0))] ;

        }
        $ret['ps'] =  $ps;

        //сравнение  доходов  и расходов
        $mon = array();
        $in = array();
        $out = array();

        $pc=[];

        $mlist = Util::genPastMonths($period);

        foreach ($mlist as $m) {
            $sql = " 
             SELECT   coalesce(sum(amount),0) as am   FROM iostate_view 
                 WHERE   
                  iotype >= 50    {$brpay}
                  AND document_date  >= " . $conn->DBDate($m['start']) . "
                  AND  document_date  <= " . $conn->DBDate($m['end']) . "
                  
                             
            ";
            $out = abs(round($conn->GetOne($sql)));
            $sql = " 
             SELECT   coalesce(sum(amount),0) as am   FROM iostate_view 
                 WHERE   
                  iotype <  50    {$brpay}
                  AND document_date  >= " . $conn->DBDate($m['start']) . "
                  AND  document_date  <= " . $conn->DBDate($m['end']) . "
                  
                             
            ";
            $in = abs(round($conn->GetOne($sql)));


            $pc[]=[$m['name'],$in,$out]  ;

        }
        
         $ret['pc'] =  $pc;

        //реализация
        $ts = [];
      
        $mlist = Util::genPastMonths($period);

        foreach ($mlist as $m) {


            $sql = "
           select  coalesce(sum(0-(e.outprice*e.quantity))) as summa 
              from entrylist_view  e

              join items_view i on e.item_id = i.item_id
              join documents_view d on d.document_id = e.document_id
              where e.item_id > 0  and e.quantity <> 0   
              and d.meta_name in ('GoodsIssue', 'POSCheck','ReturnIssue','TTN','OrderFood')
              {$br}  
              AND DATE(e.document_date) >= " . $conn->DBDate($m['start']) . "
              AND DATE(e.document_date) <= " . $conn->DBDate($m['end']) . "
            
               
        ";


            $tov = abs(round($conn->GetOne($sql)));

            $sql = "
           select  coalesce( sum(0-(e.outprice*e.quantity)) ) as summa     
              from entrylist_view  e

              join services s on e.service_id = s.service_id
             join documents_view d on d.document_id = e.document_id
               where e.service_id >0  and e.quantity <>0     
              and d.meta_name in (  'ServiceAct' ,'POSCheck' )
               {$br}   AND DATE(e.document_date) >= " . $conn->DBDate($m['start']) . "
              AND DATE(e.document_date) <= " . $conn->DBDate($m['end']) . "
                    
                  ";

            $ser = abs(round($conn->GetOne($sql)));

            $ts[] = [$m['name'],$ser,$tov];



        }
    
        $ret['ts'] =  $ts;
        
       return json_encode($ret, JSON_UNESCAPED_UNICODE);
       
    }   
    
    //мои документы
    public function mydoc($args, $post=null) {
      $ret =[];
      $currpage  = intval( $args[0] ?? 0 ) ;
     
      $pagesize  = intval( $args[1] ?? 10 ) ;
     
     
      $user = System::getUser();
      $conn =   \ZDB\DB::getConnect();
    
        $br = '';
        $brf = '';
      

        $brids = \App\ACL::getBranchIDsConstraint();
        if (strlen($brids) > 0) {
            $br = " and branch_id in ({$brids}) ";
        }
     
        if (strlen($brids) > 0) {
            $brf = " and branch_id in ({$brids}) ";
        } 
        
         $data = array();
  
            $rc =  Document::findYield("1=1   {$br}  and   user_id={$user->user_id}","document_id desc",$pagesize, $pagesize*$currpage)  ;
         
            foreach ($rc as $doc) {
                  $data[]= array(
                     'md_number'=>$doc->document_number,
                     'md_cust'=>$doc->customer_name,
                     'md_type'=>$doc->meta_desc,
                     'md_state'=>Document::getStateName($doc->state),
                     'md_date'=> H::fd($doc->document_date) ,
                     'md_amount'=> H::fa($doc->amount) 
                    
                    );
            }      
 
      $ret['rows']    =  Document::findCnt("1=1   {$br}  and   user_id={$user->user_id}" )  ;;
      $ret['docs']    = $data;
      
      return json_encode($ret, JSON_UNESCAPED_UNICODE);
       
    }
     
    //последние документы
     
   public function lastdoc($args, $post=null) {
      $ret =[];
      $currpage  = intval( $args[0] ?? 0 ) ;
     
      $pagesize  = intval( $args[1] ?? 10 ) ;
     
     
      $user = System::getUser();
      $conn =   \ZDB\DB::getConnect();
    
        $br = '';
        $brf = '';
      

        $brids = \App\ACL::getBranchIDsConstraint();
        if (strlen($brids) > 0) {
            $br = " and branch_id in ({$brids}) ";
        }
     
        if (strlen($brids) > 0) {
            $brf = " and branch_id in ({$brids}) ";
        } 
         
         $dt =  $conn->DBDate(strtotime("-1 month", time()))    ;
         
         $data = array();
  
            $rc =  Document::findYield("1=1   {$br}  and   document_date >= " . $dt,"document_date desc",$pagesize, $pagesize*$currpage)  ;
         
            foreach ($rc as $doc) {
                  $data[]= array(
                     'md_number'=>$doc->document_number,
                     'md_type'=>$doc->meta_desc,
                     'md_cust'=>$doc->customer_name,
                     'md_state'=>Document::getStateName($doc->state),
                     'md_date'=> H::fd($doc->document_date) ,
                     'md_amount'=> H::fa($doc->amount) 
                    
                    );
            }      
 
      $ret['rows']    =  Document::findCnt("1=1   {$br}  and  document_date >= " . $dt )  ;;
      $ret['docs']    = $data;
      
      return json_encode($ret, JSON_UNESCAPED_UNICODE);
       
    }

    //критическое  количество
   public function loadmq($args, $post=null) {
      $ret =[];
      $currpage  = intval( $args[0] ?? 0 ) ;
     
      $pagesize  = intval( $args[1] ?? 10 ) ;
     
     
      $user = System::getUser();
      $conn =   \ZDB\DB::getConnect();
    
        $br = '';
        $brf = '';
      

        $brids = \App\ACL::getBranchIDsConstraint();
        if (strlen($brids) > 0) {
            $br = " and branch_id in ({$brids}) ";
        }
     
        if (strlen($brids) > 0) {
            $brf = " and branch_id in ({$brids}) ";
        } 
        $cstr = \App\ACL::getStoreBranchConstraint();
        if (strlen($cstr) > 0) {
            $cstr = "    store_id in ({$cstr})  and   ";
        }       
      
      
          $sql = "select count(*)  from 
           items  i 
          left join (select  item_id, coalesce(sum( qty),0) as qty   from  store_stock  where    {$cstr}  1=1        group by  item_id    ) t
               on t.item_id = i.item_id
           
            where i.disabled  <> 1 and  coalesce(t.qty,0) < i.minqty and i.minqty>0   ";
            $cnt = $conn->GetOne($sql);

          $sql = "select coalesce(t.qty,0) as qty, i.minqty,i.itemname,i.item_code,i.item_id   from 
           items  i 
          left join (select  item_id, coalesce(sum( qty),0) as qty   from  store_stock  where    {$cstr}  1=1        group by  item_id    ) t
               on t.item_id = i.item_id
           
            where i.disabled  <> 1 and  coalesce(t.qty,0) < i.minqty and i.minqty>0 order  by  i.itemname limit  ". $pagesize*$currpage .','. $pagesize   ;
            $rs = $conn->Execute($sql);

           $data = array();
  
      
            foreach ($rs as $row) {
                   $item= array(
                     'itemname'=>$row['itemname'],
                     'item_code'=>$row['item_code'],
                   
                     'qty'=>H::fqty($row['qty']),
                     'minqty'=> H::fqty($row['minqty'])  
                      
                    );
                    
                    $d =  Document::getFirst("meta_name='GoodsReceipt' and document_id in (select document_id from entrylist_view where  item_id = {$row['item_id']})  ","document_id desc") ;
                    $item['cust'] =  $d->customer_name ?? '-';    
                    $data[]= $item;     
                    
            }      
 
      $ret['rows']    =  $cnt;
      $ret['items']    = $data;
      
      return json_encode($ret, JSON_UNESCAPED_UNICODE);
       
    }
 
   //просроченные
    public function loadt($args, $post=null) {
      $ret =[];
      $currpage  = intval( $args[0] ?? 0 ) ;
     
      $pagesize  = intval( $args[1] ?? 10 ) ;
     
     
      $user = System::getUser();
      $conn =   \ZDB\DB::getConnect();
    
        $br = '';
        $brf = '';
      

        $brids = \App\ACL::getBranchIDsConstraint();
        if (strlen($brids) > 0) {
            $br = " and branch_id in ({$brids}) ";
        }
     
        if (strlen($brids) > 0) {
            $brf = " and branch_id in ({$brids}) ";
        } 
        $cstr = \App\ACL::getStoreBranchConstraint();
        if (strlen($cstr) > 0) {
            $cstr = "    store_id in ({$cstr})  and   ";
        }       
      
      
            $stock = Stock::find(" {$cstr}   qty > 0 and sdate is not null  and sdate <  ADDDATE( now(), INTERVAL 7 day)  ","",$pagesize, $pagesize*$currpage);

       
            foreach ($stock as $row) {
                   $item= array(
                     'storename'=>$row->storename,
                     'itemname'=>$row->itemname,
                     'snumber'=>$row->snumber,
                     'qty'=>H::fqty($row->qty) 
                  
                      
                    );
                  $dt= H::fd($row->sdate)  ;
                  $item['sdate']=  "<span class=\"badge  text-bg-danger\">{$dt}</span>";
        
                  if ($row->sdate > time()) {
                      $item['sdate']=  "<span class=\"badge  text-bg-warning\">{$dt}</span>";
                  }  
                  $data[]= $item;                                         
                    
            }      
 
      $ret['rows']    =  Stock::findCnt(" {$cstr}   qty > 0 and sdate is not null  and sdate <  ADDDATE( now(), INTERVAL 7 day)  ");
      $ret['items']    = $data;
      
      return json_encode($ret, JSON_UNESCAPED_UNICODE);
       
    }
      
     
     
}
