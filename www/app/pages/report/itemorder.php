<?php

namespace App\Pages\Report;

use App\Entity\Customer;
use App\Entity\Doc\Document;
use App\Helper as H;
use Zippy\Html\Form\DropDownChoice;
use Zippy\Html\Form\Form;
use Zippy\Html\Label;
use Zippy\Html\Link\RedirectLink;
use Zippy\Html\Panel;
use Zippy\Html\Form\SubmitButton;

/**
 * Заказанные покупателями товары
 */
class ItemOrder extends \App\Pages\Base
{
     
    public function __construct() {
        parent::__construct();

        if (false == \App\ACL::checkShowReport('ItemOrder')) {
            return;
        }
   
        $this->add(new Form('filter')) ;

        $where = "status<>1 and customer_id in  (select customer_id from documents_view where meta_name='Order'  and (state= " . Document::STATE_INPROCESS . " or state =" . Document::STATE_NEW . " or state =" . Document::STATE_WP . " ) )";
        $this->filter->add(new DropDownChoice('cust', Customer::findArray('customer_name', $where, 'customer_name'), 0));
        $this->filter->add(new DropDownChoice('emp', \App\Entity\User::findArray('username', "disabled <> 1 and user_id in (select user_id from documents_view  where  meta_name  in('Order' )    )", 'username'), 0));
       $this->filter->add(new SubmitButton('onreport'))->onClick($this, 'OnSubmit');
   
        $this->add(new Panel('detail'))->setVisible(false);

        $this->detail->add(new Label('preview'));
    }

    public function OnSubmit($sender) {


        $html = $this->generateReport();
        $this->detail->preview->setText($html, true);
            \App\Session::getSession()->setExportReport("<html><head><meta http-equiv=\"Content-Type\" content=\"text/html; charset=UTF-8\"></head><body>" . $html . "</body></html>");


        $this->detail->setVisible(true);
    }

    private function generateReport() {

        $cust = $this->filter->cust->getValue();

        $detail = array();

        $where = "   meta_name='Order'  and  (state= " . Document::STATE_INPROCESS . " or state =" . Document::STATE_NEW . " )";
        if ($cust > 0) {
            $where .= " and customer_id=" . $cust;
        }
        $emp = $this->filter->emp->getValue();
        
        if ($emp > 0) {
            $where .= " and user_id=" . $emp;
        }
       
        $total = 0;
        $items = array();

        foreach (Document::findYield($where) as $doc) {

            foreach ($doc->unpackDetails('detaildata') as $item) {
                
                
                if (!isset($items[$item->item_id])) {
                    
                    $items[$item->item_id] = array('itemname' => $item->itemname, 'msr' => $item->msr, 'qty' => 0,'code'=>$item->item_code);
                }
                $items[$item->item_id]['qty'] += $item->quantity;
                $total += ($item->price * $item->quantity);
            }
        }

        
        usort($items,  function ($a, $b) {
            return $a['itemname'] <=> $b['itemname'];
        });  
        
        foreach ($items as $item) {
            
            if( doubleval($item['qty']) > 0) {
                $detail[] = array('name' => $item['itemname'], 'msr' => $item['msr'], 'code' => $item['code'], 'qty' => H::fqty($item['qty']));                
            }

        }


        $header = array(
            "_detail"       => $detail,
            'total'         => H::fa($total),
            'cust'          => $cust > 0,
            'date'          => \App\Helper::fd(time()),
            'customer_name' => $this->filter->cust->getValueName()
        );
        $report = new \App\Report('report/itemorder.tpl');

        $html = $report->generate($header);

        return $html;
    }

}
