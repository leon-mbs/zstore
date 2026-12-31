<?php

namespace App\Modules\Shop\Pages\Catalog;

use App\Application as App;
use App\Entity\Doc\Document;
use App\Entity\Customer;
use App\Modules\Shop\Basket;
use App\System;
use Zippy\Html\Form\DropDownChoice;
use Zippy\Html\Form\Form;
use Zippy\Html\Form\TextArea;
use Zippy\Html\Form\AutocompleteTextInput;
use Zippy\Html\Form\TextInput;
use Zippy\Html\Form\Date;
use Zippy\Html\Image;
use Zippy\Html\Label;
use Zippy\Html\Panel;
use Zippy\Html\Link\ClickLink;
use App\Modules\Shop\Entity\Product;

//страница формирования заказа  пользователя
class Order extends Base
{
    public $sum = 0;
    public $disc = 0;
    public $orderid = 0;
    public $basketlist;
    public $c;
    public $ad= ''; 
    public function __construct() {
        parent::__construct();
   
  
        $this->sum=0;
        $this->disc=0;
        $this->c=null;
      
        $cid = System::getCustomer() ;
        if($cid > 0) {
           $this->c =  Customer::load($cid);   
           $this->ad=  $this->c->getDiscountDesc();      
        }
         
        $this->add(new Label('actiondesc', $this->ad ))->setVisible($this->ad !='');


        $this->basketlist = Basket::getBasket()->list ??[];
       
        $form = $this->add(new Form('listform'));
        $form->onSubmit($this, 'OnUpdate');

        $form->add(new \Zippy\Html\DataList\DataView('pitem', new \Zippy\Html\DataList\ArrayDataSource(new \Zippy\Binding\PropertyBinding($this, 'basketlist')), $this, 'OnRow'))->Reload();
        $form->add(new Label('summa', new \Zippy\Binding\PropertyBinding($this, 'sum')));
        $form->add(new Label('disc', new \Zippy\Binding\PropertyBinding($this, 'disc')));
        $this->OnUpdate($this);
 
        $form = $this->add(new Form('orderform'));
        $form->add(new DropDownChoice('delivery', Document::getDeliveryTypes($this->_tvars['np'] == 1)))->onChange($this, 'OnDelivery');
        $form->add(new DropDownChoice('paytype', array(), 2)) ;
 
        if ($this->_tvars["isfood"]) {
            $form->delivery->setValue(Document::DEL_BOY);
        }

        $form->add(new Date('deldate', time())) ;
        $form->add(new \Zippy\Html\Form\Time('deltime', time() + 3600)) ;
 
        $form->add(new TextInput('email',$_COOKIE['shop_email']??''));
        $form->add(new TextInput('phone',$_COOKIE['shop_phone']??''));
        $form->add(new TextInput('firstname',$_COOKIE['shop_fn']??''));
        $form->add(new TextInput('lastname',$_COOKIE['shop_ln']??''));
        $form->add(new TextArea('address'))->setVisible(false);
        $form->add(new TextArea('notes'));
        $form->onSubmit($this, 'OnSave');
      
        if( $this->c != null) {
           
            $form->phone->setText($this->c->phone) ;
            $form->email->setText($this->c->email)  ;
            $form->address->setText($this->c->address)  ;
            $form->firstname->setText( strlen( $this->c->firstname ??'') >0 ? $this->c->firstname : $this->c->customer_name )  ;
            $form->lastname->setText($this->c->lastname)  ;
        }

        $form->add(new AutocompleteTextInput('baycity'))->onText($this, 'onTextBayCity');
        $form->baycity->onChange($this, 'onBayCity');
        $form->add(new AutocompleteTextInput('baypoint'))->onText($this, 'onTextBayPoint');;
      
        $this->OnDelivery($form->delivery);


    }

    public function OnDelivery($sender) {

        $dt = $sender->getValue();
        
        if ($dt == Document::DEL_SELF || $dt == Document::DEL_NP) {
            $this->orderform->address->setVisible(false);
        } else {
            $this->orderform->address->setVisible(true);
        }
        
        $this->orderform->baycity->setVisible($dt  == Document::DEL_NP ) ;
        $this->orderform->baypoint->setVisible($dt == Document::DEL_NP ) ;
        $this->orderform->deldate->setVisible($dt == Document::DEL_SELF  || $dt == Document::DEL_BOY) ;
        $this->orderform->deltime->setVisible($dt == Document::DEL_SELF  || $dt == Document::DEL_BOY) ;
        
    }

    public function OnUpdate($sender) {

        $this->listform->pitem->Reload();
        $this->sum = 0;
        $d   =0;
           
         

        foreach ($this->basketlist as $id=>$product) {
            $qty  = doubleval($product->quantity) ;
            if ( !($qty >0) ) {

                $this->setWarn('Невірна кількість');
                
            }
           
            $item = \App\Entity\Item::load($product->item_id);
         
            $product->price = $item->getPriceEx( ['quantity'=> $product->quantity,'customer'=> $this->c->customer_id ??0] )  ;     
            $this->basketlist[$id]->price  = $product->price;
         
            $this->sum = $this->sum + ($product->price  * $product->quantity);


        }
        $this->disc =0;
  
    
        if (doubleval($d) > 0) {
            $this->disc = \App\Helper::fa(  $this->sum * ($d/100) );
            $this->sum  =  $this->sum -  $this->disc;         
        }              
        
   
        $this->listform->disc->setVisible($this->disc >0);

        $basket = Basket::getBasket();
        $basket->list = $this->basketlist   ;
        $basket->sendCookie()  ;
        $this->listform->pitem->Reload();
    }


    public function OnDelete($sender) {
        $item_id = $sender->owner->getDataItem()->item_id;

        $basket = Basket::getBasket();
        $basket->deleteProduct($item_id) ;
        $this->basketlist = $basket->list   ;

        $this->sum = 0;
        foreach ($this->basketlist as $p) {
            $this->sum = $this->sum + ($p->price  * $p->quantity);
        }
        
		$this->listform->pitem->Reload();

        if (count($this->basketlist)==0) {
            App::Redirect("\\App\\Modules\\Shop\\Pages\\Catalog\\Main", 0);
        }
    }
    //формирование  заказа
    public function OnSave($sender) {
        if (count($this->basketlist) == 0) {
            return;
        }
        $shop = System::getOptions("shop");

        $time = trim($this->orderform->deldate->getDate());
        $time = trim($this->orderform->deltime->getDateTime($time));
        $email = trim($this->orderform->email->getText());
        $phone = trim($this->orderform->phone->getText());
        $firstname = trim($this->orderform->firstname->getText());
        $lastname = trim($this->orderform->lastname->getText());
        $delivery = $this->orderform->delivery->getValue();
        $paytype = intval($this->orderform->paytype->getValue());
        $address = $this->orderform->address->getValue();
     
        if ($delivery == 0) {

            $this->setError("Виберіть тип доставки");
            return;
        }
        if (($delivery == 2 || $delivery == 3) && strlen($address) == 0) {

            $this->setError("Введіть адресу");
            return;
        }
    
        if ($paytype == 0) {

            $this->setError("Виберіть оплату");
            return;
        }
        if ( count($this->basketlist )==0 ) {

                $this->setError('Порожній кошик');
                returm;
        }       
        foreach ($this->basketlist as $product) {
            
            $qty  = doubleval($product->quantity) ;
            if ( !($qty >0) ) {

                $this->setError('Невірна кількість');
                returm;
            }
        }
        $chp=\App\Util::checkPhone($phone) ;
        if ($chp !='') {
            $this->setError($chp);
            return;
        }
        if ($this->_tvars["isfood"] && $time < (time() + 1800)) {
            $this->setError("Невірний час доставки");
            return;
        }
        $conn = \ZDB\DB::getConnect();
        $conn->BeginTrans();

        $order = null;
        try {


            $store_id = (int)$shop["defstore"];
            $f = $shop["defbranch"] ??0;

            $store = \App\Entity\Store::load($store_id);
            if ($store != null) {
                $f = $store->branch_id;
            }


            if ($shop['ordertype'] == 1) {
                $order = Document::create('POSCheck', $f);
            } else {
                if ($shop['ordertype'] == 2) {
                    $order = Document::create('OrderFood', $f);
                } else {
                    $order = Document::create('Order', $f);
                }

            }

            $order->document_number = $order->nextNumber($shop["defbranch"] ?? 0);

            $amount = 0;
            $itlist = array();
            foreach ($this->basketlist as $product) {
                $item = \App\Entity\Item::load($product->item_id);
                $item->price = $product->price;
                $item->quantity = $product->quantity;

                $amount += ($item->price * $item->quantity);
                $itlist[$item->item_id] = $item;
            }

            $order->headerdata = array(
                'delivery'      => $delivery,
                'delivery_name' => $this->orderform->delivery->getValueName(),
                'email'         => $email,
                'deltime'       => $time,
                'phone'         => $phone,
                'store'         => $store_id,
                'ship_address'  => $address,
                'ship_name'     => trim($firstname.' '.$lastname),
                'shoporder'     => 1,
                'paytype'       => $paytype,
                'totaldisc'     => $this->disc,
                'total'         => $amount
            );
             
            
            $order->packDetails('detaildata', $itlist);

            $cid = System::getCustomer() ;
            if($cid > 0) {
                $order->customer_id = $cid;
            } else {
                $cust =  Customer::getByPhone($phone);
                if ($cust instanceof \App\Entity\Customer) {
                    $order->customer_id = $cust->customer_id;
                }

            }

            if ($order->customer_id == 0) {

                $c = new  Customer();
                $c->firstname = $firstname;
                $c->lastname= $lastname;
                $c->customer_name = trim($firstname.' '.$lastname);
                $c->email = $email;
                $c->phone = $phone;
                $c->address = $address;
                $c->type =  Customer::TYPE_BAYER;
                $c->save();
                $order->customer_id = $c->customer_id;

            }
            $order->headerdata['pricetype'] = $shop["defpricetype"];
            $order->headerdata['contact'] = trim($firstname.' '.$lastname) . ', ' . $phone;
            $order->headerdata['salesource'] = $shop['salesource'];
            $order->headerdata['shoporder'] = 1;
            $order->headerdata['waitpay'] = 1;
            if($shop['defmf']>0) {
              //  $order->headerdata['payment'] = $shop['defmf'];
            }
           
            if ($paytype == 1) {

               $order->headerdata['payment'] = $shop['mf_id'];
         
            }
            $order->notes = trim($this->orderform->notes->getText());
            $order->amount = $amount;
            $order->payamount = $amount - $this->disc;

         
        
            $order->user_id=0;

           $order->headerdata['baycity'] = $this->orderform->baycity->getKey();
           $order->headerdata['baycityname'] = $this->orderform->baycity->getText();
           $order->headerdata['baypoint'] = $this->orderform->baypoint->getKey();
           $order->headerdata['baypointname'] = $this->orderform->baypoint->getText();
           $order->headerdata['npaddressfull'] ='';
        
            if(strlen($order->headerdata['baycity'])>1) {
               $order->headerdata['npaddressfull']  .= (' '. $this->orderform->baycity->getText() );   
            }
            if(strlen($order->headerdata['baypoint'])>1) {
               $order->headerdata['npaddressfull']  .= (' '. $this->orderform->baypoint->getText() );   
            }
              
            
            
            $order->save();

            \App\Helper::insertstat(\App\Helper::STAT_ORDER_SHOP, 0, 0) ;


          //  $this->orderid = intval(preg_replace('/[^0-9]/', '', $order->document_number));
            $order->updateStatus(Document::STATE_NEW);

            if ($shop['ordertype'] == 0) {  
                $order->updateStatus(Document::STATE_WAIT);
            }  

            /*
            if ($shop['ordertype'] == 2) {  //уведомление  в арм  кухни
                $n = new \App\Entity\Notify();
                $n->user_id = \App\Entity\Notify::ARMFOOD;
                $n->dateshow = time();

                $n->message = serialize(array('document_id' => $order->document_id));

                $n->save();
            }
            */
            $conn->CommitTrans();

        } catch(\Exception $ee) {
            $this->setError($ee->getMessage());
            $conn->RollbackTrans();
             
            return;
        }


        $this->orderform->notes->setText('');
        $this->basketlist = array();
        Basket::getBasket()->list = array();

        $number = preg_replace('/[^0-9]/', '', $order->document_number);

        System::setSuccessMsg("Створено замовлення номер " . $number) ;

        
        setcookie("shop_fn",$firstname) ;
        setcookie("shop_ln",$lastname) ;
        setcookie("shop_phone",$phone) ;
        setcookie("shop_email",$email) ;
        
        
        if($paytype == 1) {
            System::getSession()->shoporderid = $order->document_id;
   
            App::Redirect("App\\Modules\\Shop\\Pages\\Catalog\\OrderPay", array($order->document_id)) ;
            return;
        }
        App::Redirect("App\\Modules\\Shop\\Pages\\Catalog\\Main") ;


    }

    public function OnRow(\Zippy\Html\DataList\DataRow $datarow) {
        $item = $datarow->getDataItem();
        $datarow->setDataItem($item);
        $datarow->add(new \Zippy\Html\Link\RedirectLink('pname', '\App\Modules\Shop\Pages\Catalog\ProductView', $item->item_id))->setValue($item->itemname);
       
        $datarow->add(new Label('price', $item->price));
        $datarow->add(new TextInput('quantity', new \Zippy\Binding\PropertyBinding($item, 'quantity'))) ;
        $datarow->add(new \Zippy\Html\Link\ClickLink('delete', $this, 'OnDelete'));
        $datarow->add(new Image('photo',$item->image_url));
    }

    public function onTextBayCity($sender) {
        $text = $sender->getText()  ;
        $api = new \App\Modules\NP\Helper();
        $list = $api->searchCity($text);

        if($list['success']!=true) return;
        $opt=[];  
        foreach($list['data'] as $d ) {
            foreach($d['Addresses'] as $c) {
               $opt[$c['Ref']]=$c['Present']; 
            }
        }
        
        return $opt;
       
    }

    public function onBayCity($sender) {
     
        $this->orderform->baypoint->setKey('');
        $this->orderform->baypoint->setText('');
    }
  
    public function onTextBayPoint($sender) {
        $text = $sender->getText()  ;
        $ref=  $this->orderform->baycity->getKey();
        $api = new \App\Modules\NP\Helper();
        $list = $api->searchPoints($ref,$text);
       
        if($list['success']!=true) return;
        
        $opt=[];  
        foreach($list['data'] as $d ) {
           $opt[$d['WarehouseIndex']]=$d['Description']; 
        }
        
        return $opt;        
    }



}
