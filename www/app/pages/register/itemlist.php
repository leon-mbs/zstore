<?php

namespace App\Pages\Register;

use App\Entity\Category;
use App\Entity\Item;
use App\Entity\Stock;
use App\Entity\Store;
use App\Entity\Entry;
use App\Entity\Doc\Document;
use App\Helper as H;
use App\System;
use Zippy\Html\DataList\DataView;
use Zippy\Html\Form\DropDownChoice;
use Zippy\Html\Form\Form;
use Zippy\Html\Form\TextInput;
use Zippy\Html\Form\CheckBox;
use Zippy\Html\Label;
use Zippy\Html\Link\ClickLink;
use Zippy\Html\Panel;
use App\Application as App;

/**
* Товари на складі
*/
class ItemList extends \App\Pages\Base
{
    public $_item;
    public $_itemr=[];
    public $_itemb=[];
    public $_totalprod;
    public $_total;
   

    public function __construct() {
        parent::__construct();
        if (false == \App\ACL::checkShowReg('ItemList')) {
            \App\Application::RedirectHome() ;
        }
        $common = System::getOptions('common');
    
        $this->add(new Form('filter'))->onSubmit($this, 'OnFilter');
        $this->filter->add(new TextInput('searchkey'));

        $catlist = array();
        $catlist[-1] = "Без категорії";
        foreach (Category::getList() as $k => $v) {
            $catlist[$k] = $v;
        }

        $this->filter->add(new DropDownChoice('searchcat', $catlist, 0));


        $prices = Item::getPriceTypeList();
        
      
       // $keys=array_keys($prices);
     //   $p=array_shift($keys);

        $this->filter->add(new DropDownChoice('searchprice', $prices, "price1"));
        $storelist = Store::getList() ;

       
        $this->filter->add(new DropDownChoice('searchtype', [], 0));
        $this->filter->add(new DropDownChoice('searchqty', [], 0));
        $this->filter->add(new DropDownChoice('searchstore', $storelist, 0));
        $this->filter->add(new TextInput('searchbrand'));
        $this->filter->searchbrand->setDataList(Item::getManufacturers());

        $emplist = \App\Entity\Employee::findArray('emp_name','disabled<>1','emp_name')  ;
        
        $this->filter->add(new DropDownChoice('searchemp', $emplist, 0));
        $this->filter->add(new CheckBox('searchterm' ));
        
        $this->add(new Panel('itempanel'));

        $this->itempanel->add(new DataView('itemlist', new ItemDataSource($this), $this, 'itemlistOnRow'));

        $this->itempanel->itemlist->setPageSize(H::getPG());
        $this->itempanel->add(new \Zippy\Html\DataList\Paginator('pag', $this->itempanel->itemlist));

        $this->itempanel->add(new ClickLink('csv', $this, 'oncsv'));
        $this->itempanel->add(new ClickLink('fromcsv', $this, 'onfromcsv'));
        $this->itempanel->add(new ClickLink('printqty', $this, 'onprint' ));
        $this->itempanel->add(new Label('totamount'));
        $this->itempanel->add(new Label('totprodamount' ));

       
        $this->add(new Panel('detailpanel'))->setVisible(false);
        $this->detailpanel->add(new ClickLink('back'))->onClick($this, 'backOnClick');
        $this->detailpanel->add(new Label('itemdetname'));

        $this->detailpanel->add(new DataView('stocklist', new DetailDataSource($this), $this, 'detailistOnRow'));
        $this->detailpanel->add(new Form('iformbay'))->onSubmit($this,'OnToPay');
        $this->detailpanel->iformbay->add(new TextInput('iformbayqty'));
        
        $cols = array(0 => '-', 'A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D', 'E' => 'E', 'F' => 'F', 'G' => 'G', 'H' => 'H', 'I' => 'I', 'J' => 'J', 'K' => 'K', 'L' => 'L', 'M' => 'M', 'N' => 'N', 'O' => 'O','P' => 'P','Q' => 'Q' );
        $sc=[];
        $v= H::getKeyVal('nimportcols','') ;
        if(strlen($v)>0) {
           $sc =     @unserialize($v) ;
        }       
        $this->add(new Panel('importpanel'))->setVisible(false);
        $form = $this->importpanel->add(new Form("iform"));
        $form->add(new DropDownChoice("itype", array(), 0))->onChange($this, "onType");

        $form->add(new DropDownChoice("icompare", array(), 0));

        $form->add(new DropDownChoice("item_type", Item::getTypes(), 0));

        $form->add(new DropDownChoice("store", Store::getList(), H::getDefStore()));
         
        $form->add(new \Zippy\Html\Form\File("filename"));
        $cols = array(0 => '-', 'A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D', 'E' => 'E', 'F' => 'F', 'G' => 'G', 'H' => 'H', 'I' => 'I', 'J' => 'J', 'K' => 'K', 'L' => 'L', 'M' => 'M', 'N' => 'N', 'O' => 'O','P' => 'P','Q' => 'Q' );
        $form->add(new DropDownChoice("colname", $cols,$sc['colname'] ?? 0));
        $form->add(new DropDownChoice("colcode", $cols,$sc['colcode'] ?? 0));
        $form->add(new DropDownChoice("colbarcode", $cols,$sc['colbarcode'] ?? 0));
        $form->add(new DropDownChoice("colcat", $cols,$sc['colcat'] ?? 0));
        $form->add(new DropDownChoice("colqty", $cols,$sc['colqty'] ?? 0));
        $form->add(new DropDownChoice("colcell", $cols,$sc['colcell'] ?? 0));
        $form->add(new DropDownChoice("coluktz", $cols,$sc['coluktz'] ?? 0));
        $form->add(new DropDownChoice("colshortname", $cols,$sc['colshortname'] ?? 0));
        $form->add(new DropDownChoice("colimage", $cols,$sc['colimage'] ?? 0));
        $form->add(new DropDownChoice("colwar", $cols,$sc['colwar'] ?? 0));
        $form->add(new DropDownChoice("colnotes", $cols,$sc['colnotes'] ?? 0));
        $form->add(new DropDownChoice("colminqty", $cols,$sc['colminqty'] ?? 0));

        $pt = \App\Entity\Item::getPriceTypeList();

        $form->add(new Label('pricename1', $pt['price1'] ??''));
        $form->add(new Label('pricename2', $pt['price2'] ??''));
        $form->add(new Label('pricename3', $pt['price3'] ??''));
        $form->add(new Label('pricename4', $pt['price4'] ??''));
        $form->add(new Label('pricename5', $pt['price5'] ??''));

        $form->add(new DropDownChoice("colprice1", $cols,$sc['colprice1'] ?? 0))->setVisible(strlen($pt['price1'] ??'')>0);
        $form->add(new DropDownChoice("colprice2", $cols,$sc['colprice2'] ?? 0))->setVisible(strlen($pt['price2'] ??'')>0);
        $form->add(new DropDownChoice("colprice3", $cols,$sc['colprice3'] ?? 0))->setVisible(strlen($pt['price3'] ??'')>0);
        $form->add(new DropDownChoice("colprice4", $cols,$sc['colprice4'] ?? 0))->setVisible(strlen($pt['price4'] ??'')>0);
        $form->add(new DropDownChoice("colprice5", $cols,$sc['colprice5'] ?? 0))->setVisible(strlen($pt['price5'] ??'')>0);



        $form->add(new DropDownChoice("colinprice", $cols,$sc['colinprice'] ?? 0));
        $form->add(new DropDownChoice("colmsr", $cols,$sc['colmsr'] ?? 0));
        $form->add(new DropDownChoice("colbrand", $cols,$sc['colbrand'] ?? 0));
        $form->add(new DropDownChoice("coldesc", $cols,$sc['coldesc'] ?? 0));
        $form->add(new CheckBox("passfirst"));
        $form->add(new CheckBox("preview"));

        $form->add(new CheckBox("noshowprice"));
        $form->add(new CheckBox("noshowshop"));
        $form->add(new ClickLink('cancrlimport'))->onClick($this, 'cancelimport');
     

        $form->onSubmit($this, "onImport");

        $this->onType($form->itype);
         
        
        
        //в закупке
        $where = "   meta_name='OrderCust'  and  state= " . Document::STATE_INPROCESS;
     
        foreach (Document::findYield($where) as $doc) {

            foreach ($doc->unpackDetails('detaildata') as $item) {
                if (!isset($this->_itemb[$item->item_id])) {
                    $this->_itemb[$item->item_id] = 0;
                }
                $this->_itemb[$item->item_id] += $item->quantity;
               
            }
        }
        
        //в резерве
        $conn = \ZDB\DB::getConnect() ;

        $sql = "SELECT  i.item_id, sum(ev.quantity) as qty  FROM entrylist_view ev 
                 JOIN items i ON ev.item_id = i.item_id
                 WHERE  tag = -64 
                 GROUP  BY   i.item_id   ";
                  

        $res = $conn->Execute($sql);        
        foreach($res as $r) {
            if (!isset($this->_itemr[$r['item_id']])) {
                $this->_itemr[$r['item_id']] = 0;
            }
            $this->_itemr[$r['item_id']] += (0- $r['qty'] );
                 
        }    
         
        $this->OnFilter(null);
        $this->_tvars['usecf'] = count($common['cflist']??[]) >0;
               

    }

    public function itemlistOnRow(  $row) {
        $item = $row->getDataItem();
        $store = $this->filter->searchstore->getValue();
        $emp = $this->filter->searchemp->getValue();
    
        $row->add(new ClickLink('itemname',$this, 'showOnClick'))->setValue($item->itemname);
   

        $row->add(new Label('code', $item->item_code));
        $row->add(new Label('brand', $item->manufacturer));
        $row->add(new Label('msr', $item->msr));
        $row->add(new Label('cell', $item->cell));

        $qty = doubleval($item->getQuantity($store,'',0,$emp) );
        $row->add(new Label('iqty', H::fqty($qty)));
        $row->add(new Label('iqtyr',  ( $this->_itemr[$item->item_id] ??0) > 0 ?  H::fqty($this->_itemr[$item->item_id]) :'' )  );
        $row->add(new Label('iqtyb',  ( $this->_itemb[$item->item_id] ??0) > 0 ?  H::fqty($this->_itemb[$item->item_id]) :'' )  );
       
      //  $row->add(new Label('minqty', H::fqty($item->minqty)));
      
        $inprice=0;
        if($this->_tvars['noshowpartion'] != true) {
           $inprice = doubleval( $item->getPartion($store,"",$emp) );  
        }
        $row->add(new Label('inprice', H::fa($inprice)));
        
        $row->add(new Label('iamount', H::fa(abs($inprice *$qty))));
        
        $pt = $this->filter->searchprice->getValue();
 
        $pr= doubleval( $item->getPrice($pt, $store) );
            
        
        $row->add(new Label('iprodprice',H::fa($pr ) ));
        $row->add(new Label('iprodamount', H::fa(abs($pr*$qty))));
      
        $row->add(new Label('cat_name', $item->cat_name));

        if ($qty > 0) {
            $this->_total += ($inprice*$qty);
            $this->_totalprod += ($pr*$qty);
        }
        $row->add(new ClickLink('show'))->onClick($this, 'showOnClick');
        if ($qty == 0) {
            $row->itemname->setAttribute('class', 'text-warning-emphasis');
        }
        if ($qty < $item->minqty && $item->minqty > 0 ) {
            $row->itemname->setAttribute('class', 'text-warning-emphasis');
        }
        if ($qty < 0) {
            $row->itemname->setAttribute('class', 'text-danger');
        }
 
        $row->add(new \Zippy\Html\Link\BookmarkableLink('imagelistitem'))->setValue($item->getImageUrl());
        $row->imagelistitem->setAttribute('href', $item->getImageUrl());
        if ($item->image_id == 0) {
            $row->imagelistitem->setVisible(false);
        }
        
      //  $store = $this->filter->searchstore->getValue();
        
        $row->add(new Label('cfval'))->setText("") ;
        if($this->_tvars['usecf'] ?? false) {
           $cf="";
           foreach($item->getcf() as $f){
               if( strlen($f->val??'')>0){
                  $cf=$cf. "<small style=\"display:block\">". $f->name.": ".$f->val."</small>" ; 
               }
           }
           if(strlen($cf) >0) {
               $row->cfval->setText($cf,true) ;
           }
        }          

    }

    public function OnFilter($sender) {
   
         $pt = $this->filter->searchprice->getValue();
         $this->_tvars['nohowprodprice'] = $pt == 'price';  
         $this->_totalprod = 0;  
         $this->_total = 0;  
         

         $this->itempanel->itemlist->Reload();

         $this->itempanel->totamount->setText((H::fa($this->_total)));
         $this->itempanel->totprodamount->setText((H::fa($this->_totalprod)));
       
      }

   
    public function detailistOnRow($row) {
        $stock = $row->getDataItem();
        $row->add(new Label('storename', $stock->storename));
        $row->add(new Label('emp_name', $stock->emp_name));
        $row->add(new Label('snumber', $stock->snumber));
        $row->add(new Label('sdate', ''));

        if (strlen($stock->snumber ?? '') > 0 && strlen($stock->sdate ?? '') > 0) {
            $row->sdate->setText(H::fd($stock->sdate));
        }
        $row->add(new Label('partion', H::fa($stock->partion)));


        $row->add(new Label('qty', H::fqty($stock->qty)));
        $row->add(new Label('amount', H::fa($stock->qty * $stock->partion)));
    

     
        $row->add(new \Zippy\Html\Link\RedirectLink("createmove", "\\App\\Pages\\Doc\\MovePart", array(0, $stock->stock_id)))->setVisible($stock->qty < 0);


    }

    public function backOnClick($sender) {

        $this->itempanel->setVisible(true);
        $this->detailpanel->setVisible(false);
    }

    public function showOnClick($sender) {
        $this->_item = $sender->getOwner()->getDataItem();
        $options = \App\System::getOptions('common');
        
        $item = Item::load($this->_item->item_id);
        $this->itempanel->setVisible(false);
        $this->detailpanel->setVisible(true);
        $this->detailpanel->itemdetname->setText($this->_item->itemname);
        $this->detailpanel->stocklist->Reload();
        
        $store = $this->filter->searchstore->getValue();
        
        $this->_tvars['i_plist'] =[];

 
        if ($this->_item->price1 > 0) {
            $p = $this->_item->getPrice('price1', $store);

            $this->_tvars['i_plist'][]=array('i_pricename'=>$options['price1'] ,'i_price'=>$p); 
        }
        if ($this->_item->price2 > 0) {
            $p = $this->_item->getPrice('price2', $store);
            $this->_tvars['i_plist'][]=array('i_pricename'=>$options['price2'],'i_price'=>$p); 
        }
        if ($this->_item->price3 > 0) {
            $p = $this->_item->getPrice('price3', $store);
            $this->_tvars['i_plist'][]=array('i_pricename'=>$options['price3'],'i_price'=>$p); 
        }
        if ($this->_item->price4 > 0) {
            $p = $this->_item->getPrice('price4', $store);
            $this->_tvars['i_plist'][]=array('i_pricename'=>$options['price4'],'i_price'=>$p); 
        }
        if ($this->_item->price5 > 0) {
            $p = $this->_item->getPrice('price5', $store);
            $this->_tvars['i_plist'][]=array('i_pricename'=>$options['price5'],'i_price'=>$p); 
        }
      
  
        $this->_tvars["i_lastsell"] ="";             
        $this->_tvars["i_lastbay"] ="";             
        $st="";
        if($store >0) {
            $st = " and stock_id in (select stock_id from store_stock  where  store_id={$store}) " ;
        }
    
     
        $e = \App\Entity\Entry::getFirst("item_id={$this->_item->item_id} and tag = -1 {$st}  ","entry_id desc")  ;
        if($e != null)  {
           $d = \App\Entity\Doc\Document::load($e->document_id)  ;    
           $this->_tvars["i_lastsell"] =  $d->document_number .' від '. H::fd($d->document_date) .'.'  ; 
           $this->_tvars["i_lastsell"] .= (' Продано  '. H::fqty(0-$e->quantity) .' по '. H::fa($e->outprice)  ) ; 
        }

        $this->detailpanel->iformbay->setVisible(false);

        $e = \App\Entity\Entry::getFirst("item_id={$this->_item->item_id} and tag = -2 {$st}    ","entry_id desc")  ;
        if($e != null)  {
           $d = \App\Entity\Doc\Document::load($e->document_id)  ;    
           $this->_tvars["i_lastbay"] =  $d->document_number .' від '. H::fd($d->document_date) .'.'  ; 
           $this->_tvars["i_lastbay"] .= (' Закуплено  '. H::fqty($e->quantity) .' по '. H::fa($e->partion)  ) ; 
           
           $this->detailpanel->iformbay->setVisible(true);
           $this->detailpanel->iformbay->iformbayqty->setText($e->quantity);
           
           
        }
        $this->_tvars["i_rate"] ='';
        if ($this->_tvars["useval"] && $item->rate > 0) {
           $this->_tvars["i_rate"]  = $item->rate . $item->val;
        }     
        
        
        
        $this->_tvars["i_avgout"] ='';
        $e = \App\Entity\Entry::getFirst("item_id={$this->_item->item_id} and quantity < 0 {$st} and tag = -1   ","entry_id asc")  ;
        if($e != null) {


            $d1 = new \DateTime( date('Y-m-d', $e->document_date ));
            $d2 = new \DateTime( date('Y-m-d',time() ));

            $interval = date_diff($d1,$d2);

            if($interval->days >30)  {
                $conn=\ZDB\DB::getConnect()  ;
                $sql="select sum(0-quantity) from entrylist_view where item_id={$item->item_id} and quantity < 0 {$st} and tag = -1   ";
                $sell =   $conn->GetOne($sql)  ;
                $sell =  number_format($sell/$interval->days*30, 1, '.', '');
                $this->_tvars["i_avgout"] = "<b>Середня продажа</b>  {$sell} в міс.<br>";
                
                
            }  
            
  
            
            
        }
        
        
        
    }

    public function OnToPay($sender){
       $qty=$sender->iformbayqty->getText() ;
       if($qty >0) {
           
          $r = $this->addItemToCO([$this->_item->item_id,$qty]);
          if($r==""){
             $sender->iformbayqty->setText('') ;                 
             $this->setSuccess('Додано') ;
          } else {
              $this->setError($r) ;
          }
       }
       
       
       
    }
    
    public function onfromcsv($sender) {
        $this->importpanel->setVisible(true);
        $this->itempanel->setVisible(false);
        $this->detailpanel->setVisible(false);
       
    }
    
    public function cancelimport($sender) {
        $this->importpanel->setVisible(false);
        $this->itempanel->setVisible(true);
        $this->detailpanel->setVisible(false);
       
    }
    
  
  
   public function onType($sender) {
        $t = $sender->getValue();

        $this->importpanel->iform->colqty->setVisible($t == 1);
        $this->importpanel->iform->store->setVisible($t == 1);
   
        $this->importpanel->iform->colinprice->setVisible($t == 1);
  
    }

    public function onImport($sender) {
        $t = $this->importpanel->iform->itype->getValue();
        $this->_tvars['isstore']  = $t==1;
        $cmp = $this->importpanel->iform->icompare->getValue();
        $store = $this->importpanel->iform->store->getValue();
        $item_type = $this->importpanel->iform->item_type->getValue();

        $preview = $this->importpanel->iform->preview->isChecked();
        $passfirst = $this->importpanel->iform->passfirst->isChecked();

        //$checkname = $this->importpanel->iform->checkname->isChecked();
        $this->_tvars['preview'] = false;

        $colname = $this->importpanel->iform->colname->getValue();
        $colcode = $this->importpanel->iform->colcode->getValue();
        $colbarcode = $this->importpanel->iform->colbarcode->getValue();
        $colcat = $this->importpanel->iform->colcat->getValue();
        $colqty = $this->importpanel->iform->colqty->getValue();
        $colinprice = $this->importpanel->iform->colinprice->getValue();
        $colmsr = $this->importpanel->iform->colmsr->getValue();
        $colcell = $this->importpanel->iform->colcell->getValue();
        $coluktz = $this->importpanel->iform->coluktz->getValue();
        $colbrand = $this->importpanel->iform->colbrand->getValue();
        $coldesc = $this->importpanel->iform->coldesc->getValue();
        $colimage = $this->importpanel->iform->colimage->getValue();
        $colshortname = $this->importpanel->iform->colshortname->getValue();
        $colwar = $this->importpanel->iform->colwar->getValue();
        $colnotes = $this->importpanel->iform->colnotes->getValue();
        $colprice1 = $this->importpanel->iform->colprice1->getValue();
        $colprice2 = $this->importpanel->iform->colprice2->getValue();
        $colprice3 = $this->importpanel->iform->colprice3->getValue();
        $colprice4 = $this->importpanel->iform->colprice4->getValue();
        $colprice5 = $this->importpanel->iform->colprice5->getValue();
        $colminqty = $this->importpanel->iform->colminqty->getValue();


        if ($t == 1 && $colqty === '0') {
            $this->setError('Не вказано колонку з кількістю');
            return;
        }
        $file = $this->importpanel->iform->filename->getFile();
        if (strlen($file['tmp_name']) == 0) {

            $this->setError('Не вибраний файл');
            return;
        }

        
        $save = array();
        $save['colname']=$colname;
        $save['colcode']=$colcode;
        $save['colbarcode']=$colbarcode;
        $save['colcat']=$colcat;
        $save['colqty']=$colqty;
        $save['colprice1']=$colprice1;
        $save['colprice2']=$colprice2;
        $save['colprice3']=$colprice3;
        $save['colprice4']=$colprice4;
        $save['colprice5']=$colprice5;
        $save['colinprice']=$colinprice;
        $save['colmsr']=$colmsr;
        $save['colcell']=$colcell;
        $save['coluktz']=$coluktz;
        $save['colbrand']=$colbrand;
        $save['coldesc']=$coldesc;
        $save['colimage']=$colimage;
        $save['colshortname']=$colshortname;
        $save['colminqty']=$colminqty;
      
  
        $letters=[];
        foreach($save as $s){
            if($s != '0') {
               $letters[]=$s; 
            }
        }
  
            
        H::setKeyVal('importcols',serialize($save)) ;
           
        
        
        $data = array();
        $oSpreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file['tmp_name']); // Вариант и для xls и xlsX


        $oCells = $oSpreadsheet->getActiveSheet()->getCellCollection();

        for ($iRow = ($passfirst ? 2 : 1); $iRow <= $oCells->getHighestRow(); $iRow++) {

            $row = array();
         //   for ($iCol = 'A'; $iCol <= $oCells->getHighestColumn(); $iCol++) {
            foreach ($letters as $iCol) {
                $oCell = $oCells->get($iCol . $iRow);
                if ($oCell) {
                    $row[$iCol] = $oCell->getValue();
                }   
            }
            $data[$iRow] = $row; 
        }

        unset($oSpreadsheet);

        $catlist=array();

        foreach(Category::findArray('cat_name', '') as $cid =>$cname) {
            $catlist[$cname]= $cid;
        }

        if ($preview) {

            $this->_tvars['preview'] = true;
            $this->_tvars['list'] = array();
            foreach ($data as $row) {

                $this->_tvars['list'][] = array(
                    'colname'    => $row[$colname] ?? '',
                    'colcode'    => $row[$colcode] ?? '',
                    'colbarcode' => $row[$colbarcode] ?? '',
                    'colcat'     => $row[$colcat] ?? '',
                    'colqty'     => $row[$colqty] ?? '',
                    'colmsr'     => $row[$colmsr] ?? '',
                    'colinprice' => $row[$colinprice] ?? '',
                    'colprice1'  => $row[$colprice1] ?? '',
                    'colprice2'  => $row[$colprice2] ?? '',
                    'colprice3'  => $row[$colprice3] ?? '',
                    'colprice4'  => $row[$colprice4] ?? '',
                    'colprice5'  => $row[$colprice5] ?? '',
                    'colbrand'   => $row[$colbrand] ?? '',
                    'colcell'    => $row[$colcell] ?? '',
                    'coluktz'    => $row[$coluktz] ?? '',
                    'coldesc'    => $row[$coldesc] ?? ''
                );
            }
            return;
        }

        $cnt = 0;
        $newitems = array();
        foreach ($data as $row) {

            $price1 =   str_replace(',', '.', trim($row[$colprice1] ?? ''));
            $price2 =   str_replace(',', '.', trim($row[$colprice2] ?? ''));
            $price3 =   str_replace(',', '.', trim($row[$colprice3] ?? ''));
            $price4 =   str_replace(',', '.', trim($row[$colprice4] ?? ''));
            $price5 =   str_replace(',', '.', trim($row[$colprice5] ?? ''));
            
            $itemcode = ''.trim($row[$colcode] ?? '');
            $brand = trim($row[$colbrand] ?? '');
            $itemname = trim($row[$colname] ?? '');
            $itembarcode = trim($row[$colbarcode] ?? '');
            $cell = trim($row[$colcell] ?? '');
            $uktz = trim($row[$coluktz] ?? '');
            $msr = trim($row[$colmsr] ?? '');
            $desc = trim($row[$coldesc] ?? '');
            $catname = trim($row[$colcat] ?? '');
            $image = trim($row[$colimage] ?? '');
            $warranty = trim($row[$colwar]?? '');
            $notes = trim($row[$colnotes]?? '');
            $shortname = trim($row[$colshortname] ?? '');
            $minqty = doubleval( str_replace(',', '.', trim($row[$colminqty] ?? '')) );
            $inprice = doubleval( str_replace(',', '.', trim($row[$colinprice] ?? '')) );
            $qty = doubleval(str_replace(',', '.', trim($row[$colqty] ?? '')));

               
            
            $cat_id = 0;

            if (strlen($catname) > 0) {

                if ($catlist[$catname] >0) {
                    $cat_id = $catlist[$catname] ;
                } else {
                    $cat = new Category();
                    $cat->cat_name = $catname;
                    $cat->save();
                    $cat_id = $cat->cat_id;
                    $catlist[$catname]  = $cat_id;
                }
            }
            $item = null;

            //поиск существующих  по коду
            if($cmp==0 && strlen($itemcode) > 0) {
                $item = Item::getFirst('item_code=' . Item::qstr($itemcode));
            }
            //   по названию
            if($cmp==1 && strlen($itemname) > 0) {
                $item = Item::getFirst('itemname=' . Item::qstr($itemname));
            }
            //   по названию  и бренду
            if($cmp==2 && strlen($itemname) > 0 && strlen($brand) > 0) {
                $item = Item::getFirst('itemname=' . Item::qstr($itemname). ' and manufacturer='. Item::qstr($brand));
            }
            //   по коду  и бренду
            if($cmp==3 && strlen($itemcode) > 0 && strlen($brand) > 0) {
                $item = Item::getFirst('item_code=' . Item::qstr($itemcode). ' and manufacturer='. Item::qstr($brand));
            }


            if ($item == null) {
                if(strlen($itemname) == 0) {
                    continue;
                }
                $item = new Item();
                $item->item_code = Item::getNextArticle()  ;
                if ($item_type > 0) {
                    $item->item_type = $item_type;
                }  
                                     
            }
            if($colname !='0')    $item->itemname = $itemname;
            if($colcode !='0')    $item->item_code = $itemcode;
            if($colbarcode !='0') $item->bar_code = $itembarcode;
            if($colmsr !='0')         $item->msr = $msr;
            if($colcell !='0')        $item->cell = $cell;
            if($coluktz !='0')        $item->uktz = $uktz;
            if($colbrand   !='0')     $item->manufacturer = $brand;
            if($coldesc !='0')        $item->description = $desc;
            if($colshortname !='0')   $item->shortname = $shortname;
            if($colwar !='0')    $item->warranty = $warranty;
            if($colnotes !='0')    $item->notes = $notes;

            
            if ($colprice1 !='0') $item->price1 =  $price1 ;
            if ($colprice2 !='0') $item->price2 =  $price2 ;
            if ($colprice3 !='0') $item->price3 =  $price3 ;
            if ($colprice4 !='0') $item->price4 =  $price4 ;
            if ($colprice5 !='0') $item->price5 =  $price5 ;
           
            if($colinprice !='0')    $item->price = $inprice;
            if($colminqty !='0')     $item->minqty = $minqty;
            if($colqty !='0')        $item->quantity = $qty;
             
            if ($cat_id > 0) {
                $item->cat_id = $cat_id;
            }
            $item->amount = doubleval($item->quantity) * doubleval($item->price);
            if($this->importpanel->iform->noshowprice->isChecked()) $item->noprice  = 1;
            if($this->importpanel->iform->noshowshop->isChecked()) $item->noshop  = 1;
      
            $item->save();
            $cnt++;
            if ($item->quantity > 0) {
                $newitems[] = $item; //для склада
            }

       
             
            if (strlen($image) > 0) {
                $item->saveImage($image);

                $item->save();

            }


        }
        if (count($newitems) > 0 && $t==1) {
            $doc = \App\Entity\Doc\Document::create('IncomeItem');
            $doc->document_number = $doc->nextNumber();
            if (strlen($doc->document_number) == 0) {
                $doc->document_number = "ПТ-00001";
            }
            $doc->document_date =  time();

            $amount = 0;
            $itlist = array();
            foreach ($newitems as $item) {
                $itlist[$item->item_id] = $item;
                $amount = $amount + (doubleval($item->quantity) * doubleval($item->price ));
            }
            $doc->packDetails('detaildata', $itlist);
            $doc->amount = H::fa($amount);
            $doc->payamount = 0;
          
            $doc->headerdata['payed'] = 0;
            $doc->notes = 'Импорт с Excel';
            $doc->headerdata['store'] = $store;
            $doc->headerdata['storename'] = $this->importpanel->iform->store->getValueName();

            $doc->headerdata['payed'] = 0;

            $doc->save();
            $doc->updateStatus(\App\Entity\Doc\Document::STATE_NEW);
            $doc->updateStatus(\App\Entity\Doc\Document::STATE_EXECUTED);
        }

        $this->setSuccess("Імпортовано {$cnt} ТМЦ");
        
     
        $this->itempanel->itemlist->Reload();
        $this->importpanel->setVisible(false);
        $this->itempanel->setVisible(true);
        $this->detailpanel->setVisible(false);
        
    }
   
    
    public function oncsv($sender) {
        $store = $this->filter->searchstore->getValue();
        $list = $this->itempanel->itemlist->getDataSource()->getItems(-1, -1, 'itemname');

        $common = System::getOptions('common') ;
        $pt = $this->filter->searchprice->getValue();


        $header = array();
        $data = array();

        $header['A1'] = "Найменуваня";
        $header['B1'] = "Артикул";
        $header['C1'] = "Штрих-код";
        $header['D1'] = "Од.";
        $header['E1'] = "Категорія";
        $header['F1'] = "Бренд";
        $header['G1'] = "Комірка";
        $header['H1'] = "Кіл.";
        $header['I1'] = "Обл. ціна";
        if($this->_tvars["noshowpartion"] == true) {
            $header['I1'] ='';
        }

        if(strlen($common['price1'])) {
            $header['J1'] = $common['price1'];
        }
        if(strlen($common['price2'])) {
            $header['K1'] = $common['price2'];
        }
        if(strlen($common['price3'])) {
            $header['L1'] = $common['price3'];
        }
        if(strlen($common['price4'])) {
            $header['M1'] = $common['price4'];
        }
        if(strlen($common['price5'])) {
            $header['N1'] = $common['price5'];
        }

        $header['O1'] = "На суму";
        $header['P1'] = "Опис";

        $i = 1;
        foreach ($list as $item) {
            
            $itemor = Item::load($item->item_id) ;
            
            $i++;
            $data['A' . $i] = $item->itemname;
            $data['B' . $i] = $item->item_code;
            $data['C' . $i] = $item->bar_code;
            $data['D' . $i] = $item->msr;
            $data['E' . $i] = $item->cat_name;
            $data['F' . $i] = $item->manufacturer;
            $data['G' . $i] = $itemor->cell;
            $qty = $item->getQuantity($store);
            $pr = $item->getPartion($store);
            
            
            $data['H' . $i] = H::fqty($qty);
            $data['I' . $i] = H::fa($pr);
            if($this->_tvars["noshowpartion"] == true) {
                $data['I' . $i] ='';
            }


            if ($item->price1 > 0) {
                $data['J' . $i] = $item->getPrice('price1', $store);
            }
            if ($item->price2 > 0) {
                $data['K' . $i] = $item->getPrice('price2', $store);
            }
            if ($item->price3 > 0) {
                $data['L' . $i] = $item->getPrice('price3', $store);
            }
            if ($item->price4 > 0) {
                $data['M' . $i] = $item->getPrice('price4', $store);
            }
            if ($item->price5 > 0) {
                $data['N' . $i] = $item->getPrice('price5', $store);
            }

            if($pt=='price') {
                $am = $qty * $pr;
            } else {
                $am = $qty * $item->getPrice($pt, $store) ;
            }
            $data['O' . $i] = H::fa(abs($am));
            $data['P' . $i] = $itemor->description;

        }


        H::exportExcel($data, $header, 'itemlist.xlsx');
    }

    public function onprint($sender) {
        $store = $this->filter->searchstore->getValue();

        $items = array();
        $onpage = (new ItemDataSource($this))->getItems(-1, -1, "itemname") ;
        foreach ($onpage as $it) {

            $qty = intval($it->getQuantity($store));
            if($qty >0) {
                $it->quantity = $qty;
                $it->printqty = $qty;
                $items[] = $it;
            }


        }
        if (count($items) == 0) {
            return;
        }
        $this->printLabelForm($items);
          
      
        

    }

}

class ItemDataSource implements \Zippy\Interfaces\DataSource
{
    private $page;

    public function __construct($page) {
        $this->page = $page;
    }

    private function getWhere($p=false) {
       
        $conn = $conn = \ZDB\DB::getConnect();

        $form = $this->page->filter;
       
        $cat = $form->searchcat->getValue();
        $store = $form->searchstore->getValue();
        $emp = $form->searchemp->getValue();
           
       
        $sqty = $form->searchqty->getValue();
        $where = "   disabled <> 1 ";
   
        $stw="";                       

        $cstr = \App\ACL::getStoreBranchConstraint();
        if (strlen($cstr) > 0) {
            $stw = "  and  store_id in ( {$cstr}  )     ";
        }
     
    
        
     
        if ($cat != 0) {
            if ($cat == -1) {
                $where = $where . " and cat_id=0";
            } else {


                $c = Category::load($cat) ;
                $ch = $c==null ? [] :  $c->getChildren();
                $ch[]=$cat;

                $cats = implode(",", $ch)  ;
                $where = $where . " and cat_id in ({$cats}) " ;
            }
        }
        $str="";
        $wemp="";
        
        if ($emp > 0) {
            $wemp =   " and  coalesce(emp_id,0)={$emp}  ";
            $str .= " and coalesce(emp_id,0)={$emp} ";            
        }        
        if ($store > 0) {
            $where = $where . " and item_id in (select item_id from store_stock where 1=1 {$stw}   and store_id={$store} {$wemp} ) ";
            $str .= " and store_id={$store}";
        } else {
            $where = $where . " and item_id in (select item_id from store_stock where 1=1 {$stw}  {$wemp} ) ";
        }
        if ($form->searchterm->isChecked()  ) {   
            $where = $where . " and item_id in (select item_id from store_stock where sdate is not null and sdate < CURDATE()  ) ";
            
        }      
        if($sqty==0) {
           $where .= "  and  ( select coalesce(sum(st1.qty),0 ) from store_stock st1 where st1.item_id= items_view.item_id {$str} ) >0 ";
        }
        if($sqty==1) {
           $where .= "  and  ( select coalesce(sum(st1.qty),0 ) from store_stock st1 where st1.item_id= items_view.item_id {$str}) <0 ";
        }
        $stype = $form->searchtype->getValue();
        if ($stype > 0) {
            $where = $where . " and   item_type={$stype}  ";
        }     
        
        $text = trim($form->searchkey->getText());
        if (strlen($text) > 0) {
         
            if ($p == false) {
                $det = Item::qstr('%' . "<cflist>%{$text}%</cflist>" . '%');
                $text = Item::qstr('%' . $text . '%');
                $where = $where . " and (itemname like {$text} or item_code like {$text}  or bar_code like {$text}  or description like {$text}  or detail like {$det}  )  ";
            } else {
                $text = Item::qstr($text);
                $text_ = trim($text,"'") ;
                
                $where = $where . " and (itemname = {$text} or item_code = {$text}  or bar_code = {$text}   or detail like '%<bar_code1><![CDATA[{$text_}]]></bar_code1>%'   or detail like '%<bar_code2><![CDATA[{$text_}]]></bar_code2>%'  or item_id in (select item_id from store_stock where snumber like {$text} ) or item_id in (select item_id from taglist where  tag_type=3 and tag_name={$text}  ) )   ";
            }
    

        }
        $brand = $form->searchbrand->getText();

        if (strlen($brand) > 0) {
            $brand = Item::qstr($brand);
            $where = $where . " and item_id in (select item_id from items where  manufacturer = {$brand}  ) ";

        }
       

        return $where;
    }

    public function getItemCount() {
        return Item::findCnt($this->getWhere());
    }

    public function getItems($start, $count, $sortfield = null, $asc = null) {

        $l = Item::find($this->getWhere(), "itemname asc", $count, $start);
        
        foreach (Item::findYield($this->getWhere(true), "itemname asc", $count, $start) as $k => $v) {
            $l[$k] = $v;
        }
        return $l;

    }

    public function getItem($id) {
        return Stock::load($id);
    }

}

class DetailDataSource implements \Zippy\Interfaces\DataSource
{
    private $page;

    public function __construct($page) {
        $this->page = $page;
    }

    private function getWhere() {


        $form = $this->page->filter;
        $where = "item_id = {$this->page->_item->item_id} and   qty <> 0   ";
        
        
        $cstr = \App\ACL::getStoreBranchConstraint();
        if (strlen($cstr) > 0) {
            $cstr = "  and  store_id in ({$cstr})      ";
        }
                
        $where = $where . $cstr ;
        $store = $form->searchstore->getValue();
        if ($store > 0) {
            $where = $where . " and   store_id={$store}  ";
        }
        if ($form->searchterm->isChecked()  ) {   
             $where = $where . "   and sdate is not null and sdate < CURDATE()   ";
            
        }         
        $emp = $form->searchemp->getValue();
        if ($emp > 0) {
            $where = $where . " and  emp_id={$emp}  ";
        }
          
        return $where;
    }

    public function getItemCount() {
        return Stock::findCnt($this->getWhere());
    }

    public function getItems($start, $count, $sortfield = null, $asc = null) {
        return Stock::find($this->getWhere(), "stock_id", $count, $start);
    }

    public function getItem($id) {
        return Stock::load($id);
    }

}
