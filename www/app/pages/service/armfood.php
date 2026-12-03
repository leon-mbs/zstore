<?php

namespace App\Pages\Service;

use App\Entity\Customer;
use App\Entity\Doc\Document;
use App\Entity\Item;
use App\Entity\Category;
use App\Helper as H;
use App\System;
use Zippy\Html\DataList\DataView;
use Zippy\Html\DataList\ArrayDataSource;
use Zippy\Html\Image;
use Zippy\Html\Form\AutocompleteTextInput;
use Zippy\Html\Form\Button;
use Zippy\Html\Form\Date;
use Zippy\Html\Form\DropDownChoice;
use Zippy\Html\Form\Form;
use Zippy\Html\Form\SubmitButton;
use Zippy\Html\Form\TextArea;
use Zippy\Html\Form\TextInput;
use Zippy\Html\Form\CheckBox;
use Zippy\Html\Label;
use Zippy\Html\Panel;
use Zippy\Binding\PropertyBinding as Bind;
use Zippy\Html\Link\ClickLink;
use Zippy\Html\Link\SubmitLink;
use Zippy\Html\Link\BookmarkableLink;

/**
 * АРМ кассира общепита
 */
class ARMFood extends \App\Pages\Base
{
    private $_pricetype;
    private $_worktype = 0;
    private $_pos;
    private $_store;
    public  $_pt       = -1;  //тип оплаты
    public  $_ct       = -1;  //тип чека


    private $_doc;
    public $_itemlist = [];
    public $_catlist  = [];
    public $_prodlist = [];
    public $_doclist  = [];
    
    public $_prodvarlist  = [];
    public $_vblist  = [];
    public $_vbdetlist  = [];
    private $_vbitem;
    
    public function __construct() {
        parent::__construct();

        if (false == \App\ACL::checkShowSer('ARMFood')) {
            return;
        }
        $food = System::getOptions("food");
        if (!is_array($food)) {
            $food = array();
            $this->setWarn('Не вказано параметри в  налаштуваннях');
        }
        $this->_worktype = intval( $food['worktype'] );

        $this->_tvars['delivery'] = $food['delivery'] ?? 0;
        $this->_tvars['tables'] = $food['tables'] ?? 0;
        $this->_tvars['packicon'] = $food['pack'] ?? 0;
        $this->_tvars['diffbp'] = $food['diffbp'] ?? 0;
        $this->_tvars['baricon'] = $this->_worktype > 0  ;
        $this->_tvars['menuimage'] = true ;
     
       
        if($this->_worktype==0) {
           $this->_tvars['diffbp'] = 0;
        }
        if($this->_tvars['diffbp'] == 1) {
           $this->_tvars['baricon'] =0; 
        }

        $filter = \App\Filter::getFilter("armfood");
        if ($filter->isEmpty()) {
            $filter->pos = 0;
            $filter->menuimages = 0;
            $filter->modeof = 0;
            $filter->store = H::getDefStore();
            $filter->pricetype = $food['pricetype'] ?? 'price1';

            $filter->nal = H::getDefMF();
            $filter->beznal = H::getDefMF();

        }
        if($this->_tvars['useimages'] == false || $filter->menuimages==0){
             $this->_tvars['menuimage'] = false ;
         }  
        $this->_tvars['modeof'] = $filter->modeof ??0;
             
        //обшие настройки
        $this->add(new Form('setupform'))->onSubmit($this, 'setupOnClick');

        $this->setupform->add(new DropDownChoice('pos', \App\Entity\Pos::findArray('pos_name', ''), $filter->pos));
        $this->setupform->add(new DropDownChoice('store', \App\Entity\Store::getList(), $filter->store));
        $this->setupform->add(new DropDownChoice('nal', \App\Entity\MoneyFund::getList(1), $filter->nal));
        $this->setupform->add(new DropDownChoice('beznal', \App\Entity\MoneyFund::getList(2), $filter->beznal));
        $this->setupform->add(new CheckBox('menuimages', $filter->menuimages ));
        $this->setupform->add(new CheckBox('modeof', $filter->modeof ));
        $this->setupform->add(new ClickLink('options', $this, 'onOptions'));
        $this->setupform->add(new ClickLink('variations', $this, 'onVariations'));
   
        //список  заказов
        $this->add(new Panel('orderlistpan'))->setVisible(false);

        $this->orderlistpan->add(new ClickLink('neworder', $this, 'onNewOrder'));
        $this->orderlistpan->add(new DataView('orderlist', new ArrayDataSource($this, '_doclist'), $this, 'onDocRow'));
        $this->orderlistpan->add(new \Zippy\Html\DataList\Paginator('pag', $this->orderlistpan->orderlist));
        $this->orderlistpan->orderlist->setPageSize(H::getPG());

        $this->orderlistpan->add(new DataView('orderlist_of', new ArrayDataSource($this, '_doclist'), $this, 'onDocRowOf'));
 
        $this->orderlistpan->add(new ClickLink('refresh'))->onClick($this, 'updateorderlist');

        $this->orderlistpan->add(new Form('searchform'))->onSubmit($this, 'updateorderlist');
        $this->orderlistpan->searchform->add(new AutocompleteTextInput('searchcust'))->onText($this, 'OnAutoCustomer');
        $this->orderlistpan->searchform->add(new TextInput('searchnumber', $filter->searchnumber));

        //панель статуса,  просмотр
        $this->orderlistpan->add(new Panel('statuspan'))->setVisible(false);


        $this->orderlistpan->statuspan->add(new \App\Widgets\DocView('docview'))->setVisible(false);

        //оформление заказа

        $this->add(new Panel('docpanel'))->setVisible(false);

        $this->docpanel->add(new Panel('catpan'))->setVisible(false);
        $this->docpanel->catpan->add(new DataView('catlist', new ArrayDataSource($this, '_catlist'), $this, 'onCatRow'));
        $this->docpanel->catpan->add(new ClickLink('stopcat', $this, 'onStopCat'));

        $this->docpanel->add(new Panel('prodpan'))->setVisible(false);
        $this->docpanel->prodpan->add(new DataView('prodlist', new ArrayDataSource($this, '_prodlist'), $this, 'onProdRow'));
        $this->docpanel->prodpan->add(new ClickLink('stopprod', $this, 'onStopCat'));

        $this->docpanel->add(new Panel('varprodpan'))->setVisible(false);
        $this->docpanel->varprodpan->add(new DataView('varprodlist', new ArrayDataSource($this, '_prodvarlist'), $this, 'onProdVarRow'));
        $this->docpanel->varprodpan->add(new ClickLink('stopvar', $this, 'onStopVar'));

        $this->docpanel->add(new Form('navbar'));
        $this->docpanel->navbar->add(new ClickLink('toorderlist', $this, 'onOrderList'));
        $this->docpanel->navbar->add(new ClickLink('openshift', $this, 'OnOpenShift'));
        $this->docpanel->navbar->add(new ClickLink('closeshift', $this, 'OnCloseShift'));
      
        $this->docpanel->add(new Form('navform'));

        $this->docpanel->navform->add(new TextInput('barcode'));
        $this->docpanel->navform->add(new SubmitLink('addcode'))->onClick($this, 'addcodeOnClick');

        $this->docpanel->navform->add(new SubmitButton('baddnewpos'))->onClick($this, 'addnewposOnClick');

        $this->docpanel->navform->add(new AutocompleteTextInput('itemfast'))->onText($this, 'OnAutoItem');
        $this->docpanel->navform->add(new SubmitButton('addfast'))->onClick($this, 'addfastOnClick');

        $this->docpanel->navform->add(new TextInput('promocode'));
        $this->docpanel->navform->promocode->setVisible(\App\Entity\PromoCode::findCnt('') > 0);
  
        $this->docpanel->add(new Form('listsform'))->setVisible(false);
        $this->docpanel->listsform->add(new DataView('itemlist', new ArrayDataSource($this, '_itemlist'), $this, 'onItemRow'));
        $this->docpanel->listsform->add(new DataView('itemlist_of', new ArrayDataSource($this, '_itemlist'), $this, 'onItemRowOf'));
        $this->docpanel->listsform->add(new SubmitButton('saveak'))->onClick($this, 'tosaveakOnClick');
 
        $this->docpanel->listsform->add(new SubmitButton('btosave'))->onClick($this, 'tosaveOnClick');
        $this->docpanel->listsform->add(new SubmitButton('btopay'))->onClick($this, 'topayOnClick');
        $this->docpanel->listsform->add(new SubmitButton('btoprod'))->onClick($this, 'toprodOnClick');
        $this->docpanel->listsform->add(new SubmitButton('btodel'))->onClick($this, 'todelOnClick');
        
    //    $this->docpanel->listsform->btopay->setVisible($this->_worktype<2);
        $this->docpanel->listsform->btoprod->setVisible($this->_worktype==2);

        
        $this->docpanel->listsform->add(new Label('totalamount_of', "0"));
        $this->docpanel->listsform->add(new Label('totalamount', "0"));
        $this->docpanel->listsform->add(new TextInput('totaldisc', "0"));
        $this->docpanel->listsform->add(new TextInput('bonus', "0"));

        $this->docpanel->listsform->add(new DropDownChoice('execuser', \App\Entity\User::findArray('username', 'disabled<>1', 'username')));

        $this->docpanel->listsform->add(new TextInput('address'));
        $this->docpanel->listsform->add(new Date('dt', time()));
        $this->docpanel->listsform->add(new \Zippy\Html\Form\Time('time'));
        $this->docpanel->listsform->add(new TextInput('notes'));
        $this->docpanel->listsform->add(new TextInput('contact'));
        $this->docpanel->listsform->add(new TextInput('table'));
        $this->docpanel->listsform->add(new DropDownChoice('delivery', [], 0))->onChange($this, 'OnDelivery');
        $this->docpanel->listsform->add(new ClickLink('addcust'))->onClick($this, 'addcustOnClick');
        $this->docpanel->listsform->add(new Label('custinfo'))->setVisible(false);

        $this->docpanel->listsform->add(new AutocompleteTextInput('customer'))->onText($this, 'OnAutoCustomer');
        $this->docpanel->listsform->customer->onChange($this, 'OnChangeCustomer');
        $this->docpanel->listsform->add(new \Zippy\Html\Link\BookmarkableLink('cinfo'));

        $this->docpanel->listsform->add(new TextInput('editqtyi'));
        $this->docpanel->listsform->add(new TextInput('editqtyq'));
        $this->docpanel->listsform->add(new SubmitButton('beditqty'))->onClick($this, 'editqtyOnClick');
        $this->docpanel->listsform->add(new TextInput('akitemid'));
        $this->docpanel->listsform->add(new TextArea('aklist'));
        $this->docpanel->listsform->add(new CheckBox('akpass'));
        $bind = new  \Zippy\Binding\PropertyBinding($this, '_ct');
        $this->docpanel->listsform->add(new \Zippy\Html\Form\RadioButton('bpprod', $bind, 1));
        $this->docpanel->listsform->add(new \Zippy\Html\Form\RadioButton('bpbar', $bind, 2));
        $this->docpanel->listsform->add(new \Zippy\Html\Form\CheckBox('passprod' ))->setVisible($this->_worktype>0);

 
        $this->docpanel->add(new Form('payform'))->setVisible(false);
        $this->docpanel->payform->add(new TextInput('pfforpay'));
        $this->docpanel->payform->add(new TextInput('pfpayed'));
        $this->docpanel->payform->add(new TextInput('pfrest'));
        $this->docpanel->payform->add(new TextInput('pftrans'));

        $this->docpanel->payform->add(new TextInput('pfexch2b'));

        $this->docpanel->payform->add(new CheckBox('passfisc'));
      

        $bind = new  \Zippy\Binding\PropertyBinding($this, '_pt');
        $this->docpanel->payform->add(new \Zippy\Html\Form\RadioButton('pfnal', $bind, 1));
        $this->docpanel->payform->add(new \Zippy\Html\Form\RadioButton('pfbeznal', $bind, 2));

        $this->docpanel->payform->add(new ClickLink('bbackitems'))->onClick($this, 'backItemsOnClick');
        $this->docpanel->payform->add(new SubmitButton('btocheck'))->onClick($this, 'payandcloseOnClick');
        $this->docpanel->add(new Panel('checkpan'))->setVisible(false);
        $this->docpanel->checkpan->add(new ClickLink('bnewcheck'))->onClick($this, 'onNewOrder');
        $this->docpanel->checkpan->add(new Label('checktext'));
        $this->docpanel->checkpan->add(new Button('btoprint'))->onClick($this, "OnPrint", true);

        $this->docpanel->add(new Panel('billpan'))->setVisible(false);
        $this->docpanel->billpan->add(new ClickLink('bnewcheck2'))->onClick($this, 'onNewOrder');
        $this->docpanel->billpan->add(new Label('billtext'));
        $this->docpanel->billpan->add(new Button('btoprintbill'))->onClick($this, "OnPrintBill", true);

        //добавление нового контрагента
        $this->add(new Form('editcust'))->setVisible(false);
        $this->editcust->add(new TextInput('editcustname'));
        $this->editcust->add(new TextInput('editphone'));

        $this->editcust->add(new Button('cancelcust'))->onClick($this, 'cancelcustOnClick');
        $this->editcust->add(new SubmitButton('savecust'))->onClick($this, 'savecustOnClick');

        $this->OnDelivery($this->docpanel->listsform->delivery);
        
        
  
        $this->add(new Form('optionsform'))->onSubmit($this, 'saveOptions');
        $this->optionsform->add(new DropDownChoice('foodpricetype', \App\Entity\Item::getPriceTypeList(), $food['pricetype']));
        $this->optionsform->add(new DropDownChoice('foodpricetypeout', \App\Entity\Item::getPriceTypeList(), $food['pricetypeout']??0));
        $this->optionsform->add(new DropDownChoice('foodworktype', array(), $food['worktype']));
        $this->optionsform->add(new CheckBox('fooddelivery', $food['delivery']));
        $this->optionsform->add(new CheckBox('foodtables', $food['tables']));
        $this->optionsform->add(new CheckBox('foodpack', $food['pack']));
        $this->optionsform->add(new CheckBox('diffbp', $food['diffbp']));
        $this->optionsform->add(new CheckBox('foodbell', $food['bell']??0));


        $this->optionsform->add(new Textinput('goodname', $food['name']));
        $this->optionsform->add(new Textinput('goodaddress', $food['address']));
        $this->optionsform->add(new Textinput('goodphone', $food['phone']));
        $this->optionsform->add(new Textinput('timepn', $food['timepn']));
        $this->optionsform->add(new Textinput('timesa', $food['timesa']));
        $this->optionsform->add(new Textinput('timesu', $food['timesu']));
        $this->optionsform->add(new ClickLink('cancelopt', $this,"OnCancelOpt"));
        $this->optionsform->setVisible(false) ;

        $menu= \App\Entity\Category::findArray('cat_name', "detail  not  like '%<nofastfood>1</nofastfood>%' and coalesce(parent_id,0)=0",'cat_name')  ;
       
        $this->optionsform->add(new DropDownChoice('foodbasemenu',$menu,$food['foodbasemenu']));
        $this->optionsform->add(new DropDownChoice('foodmenu2',$menu,$food['foodmenu2']));
        $this->optionsform->add(new DropDownChoice('foodmenu3',$menu,$food['foodmenu3']));
        $this->optionsform->add(new DropDownChoice('foodmenu4',$menu,$food['foodmenu4']));
        
        $this->add(new Panel('varpan'))->setVisible(false);
        $this->varpan->add(new ClickLink('backvar', $this,"OnCancelOpt"));
        $this->varpan->add(new Form('varbaseform'))->onSubmit($this, 'addVBItem');
        $this->varpan->varbaseform->add(new DropDownChoice('varbaseitem'));
        $this->varpan->add(new DataView('varbaselist', new ArrayDataSource($this, '_vblist'), $this, 'onVBRow'));
         
        $this->add(new Panel('varpandet'))->setVisible(false);
        $this->varpandet->add(new ClickLink('backvardet', $this,"OnBackVbDet"));
        $this->varpandet->add(new Label('vbbasename'));
        $this->varpandet->add(new Form('vardetform'))->onSubmit($this, 'addVBItemDet');
        $this->varpandet->vardetform->add(new DropDownChoice('vardetitem'));
        $this->varpandet->add(new DataView('vardetlist', new ArrayDataSource($this, '_vbdetlist'), $this, 'onVBDetRow'));
        
        
        $this->add(new Form('trform'));  
        $this->trform->add(new AutocompleteTextInput('tritemfrom'))->onText($this, 'OnAutoItemTr');   
        $this->trform->add(new AutocompleteTextInput('tritemto'))->onText($this, 'OnAutoItemTr');   
        $this->trform->add(new TextInput('tritemqty')) ; 
        $this->trform->add(new SubmitButton('btntr'))->onClick($this,"onTr",true) ; 
      
   
  
        //служебное внесение
        $this->add(new Form('paysin'))->onSubmit($this, 'onSinout') ;
        $this->paysin->add(new TextInput('sinsum'));
        $this->paysin->add(new DropDownChoice('siniostate',\App\Entity\IOState::getTypeListInM()));
        //служебная выдача
        $this->add(new Form('paysout'))->onSubmit($this, 'onSinout') ;
        $this->paysout->add(new TextInput('soutsum'));
        $this->paysout->add(new DropDownChoice('soutiostate', \App\Entity\IOState::getTypeListOutM()));
         
        
         
        if($this->_tvars['useimages'] == false || $filter->menuimages==0){
             $this->_tvars['menuimage'] = false ;
        }
        
    }

    public function setupOnClick($sender) {
        $store = $this->setupform->store->getValue();
        $nal = $this->setupform->nal->getValue();
        $beznal = $this->setupform->beznal->getValue();

        $this->_pos = \App\Entity\Pos::load($this->setupform->pos->getValue());

        if ($store == 0 || $nal == 0 || $beznal == 0 || $this->_pos == null) {
            $this->setError("Не зазначено всі дані");
            return;
        }
        $filter = \App\Filter::getFilter("armfood");


        $filter->store = $store;
        $filter->pos = $this->_pos->pos_id;

        $filter->menuimages = $this->setupform->menuimages->isChecked() ?1:0;
        $filter->modeof = $this->setupform->modeof->isChecked() ?1:0;
        $filter->nal = $nal;
        $filter->beznal = $beznal;
        $this->_store = $store;
        $this->_pricetype = $filter->pricetype;

        if($this->_pos->usefisc != 1) {
            $this->_tvars['fiscal']  = false;
        }
        if($this->_pos->usefreg != 1) {
            $this->_tvars['freg']  = false;
        } else {
            $this->_tvars['scriptfreg']  = $this->_pos->scriptfreg;
        }
        $this->_tvars['fiscaltestmode']  = $this->_pos->testing==1;
        if($this->_tvars['useimages'] == false || $filter->menuimages==0){
             $this->_tvars['menuimage'] = false ;
        }
        $this->_tvars['modeof'] = $filter->modeof ??0;

        $this->setupform->setVisible(false);
  
        $this->onNewOrder();
    }

    public function onNewOrder($sender = null) {
        //  $this->orderlistpan->statuspan->setVisible(true);
        $this->docpanel->setVisible(true);

        $this->docpanel->listsform->setVisible(true);
      
        $this->docpanel->listsform->clean();

        $this->docpanel->listsform->dt->setDate(time());
        $this->docpanel->listsform->time->setDateTime(time() + 3600);
        $this->docpanel->navform->setVisible(true);
        $this->docpanel->navform->clean();

        $this->orderlistpan->setVisible(false);
        $this->docpanel->checkpan->setVisible(false);

        $this->_doc = \App\Entity\Doc\Document::create('OrderFood');
        $this->_doc->headerdata['delivery'] = 0;

        $this->_itemlist = array();

        $this->docpanel->listsform->itemlist->Reload();
        $this->docpanel->listsform->itemlist_of->Reload();
        $this->calcTotal();
        $this->orderlistpan->searchform->clean();

        $this->docpanel->listsform->delivery->setValue(0);
        //      $this->docpanel->listsform->execuser->setValue(0);
        $this->OnDelivery($this->docpanel->listsform->delivery);

        $this->docpanel->listsform->addcust->setVisible(true) ;
        $this->docpanel->listsform->cinfo->setVisible(false) ;
        $this->_pt = -1;
        $this->_ct = -1;


    }

    public function OnDelivery($sender) {
        $this->docpanel->listsform->contact->setVisible(false);
        $this->docpanel->listsform->address->setVisible(false);
        $this->docpanel->listsform->dt->setVisible(false);
        $this->docpanel->listsform->time->setVisible(false);
        $this->docpanel->listsform->table->setVisible(false);
    //    $this->docpanel->listsform->btopay->setVisible(false);
        $this->docpanel->listsform->btodel->setVisible(false);
        $this->docpanel->listsform->btoprod->setVisible(false);

        if ($sender->getValue() == 0) {
            $this->docpanel->listsform->table->setVisible(true);
            if ($this->_worktype == 0 || $this->_worktype == 1) {
       //         $this->docpanel->listsform->btopay->setVisible(true);
            }
            if ($this->_worktype == 2) {
                $this->docpanel->listsform->btoprod->setVisible(true);
            }
        }
        if ($sender->getValue() > 0) {
            $this->docpanel->listsform->dt->setVisible(true);
            $this->docpanel->listsform->time->setVisible(true);
            $this->docpanel->listsform->btodel->setVisible(true);
            $this->docpanel->listsform->contact->setVisible(true);
        }
        if ($sender->getValue() > 1) {
            $this->docpanel->listsform->address->setVisible(true);

        }
    }

    //открыть список  ордеров
    public function onOrderList($sender) {
        $this->docpanel->setVisible(false);
        $this->docpanel->prodpan->setVisible(false);
        $this->docpanel->catpan->setVisible(false);
        $this->docpanel->catpan->setVisible(false);
        $this->docpanel->payform->setVisible(false);
        $this->docpanel->checkpan->setVisible(false);

        $this->orderlistpan->setVisible(true);
        $this->orderlistpan->statuspan->setVisible(true);
        $this->orderlistpan->searchform->clean();
        $this->updateorderlist(null);
    }

    public function addfastOnClick($sender) {
         $key=$this->docpanel->navform->itemfast->getKey();  

         if($key >0){
             
           $item = Item::load($key);
           $item = $this->calcitem($item);
     
           $this->addItem($item);
 
         }
         
         $this->docpanel->navform->itemfast->setKey(0);  
         $this->docpanel->navform->itemfast->setText('');  
         
    }
 
    public function OnAutoItem($sender) {
        $text = trim($sender->getText());
        $like = Item::qstr('%' . $text . '%');
         
        return Item::findArray('itemname',"disabled<>1  and  item_type in (1,4,5 )  and  (itemname like {$like} or item_code like {$like} ) and cat_id in (select cat_id from item_cat where detail  not  like '%<nofastfood>1</nofastfood>%')  and detail  not  like '%<isbasevarfood>1</isbasevarfood>%' "  );        
    }
     
    public function addnewposOnClick($sender) {
        $this->docpanel->catpan->setVisible(true);
        $this->docpanel->prodpan->setVisible(false);
     //   $this->docpanel->listsform->setVisible(false);
     //   $this->docpanel->navform->setVisible(false);


        $this->_catlist = Category::find(" cat_id in(select cat_id from  items where  disabled <>1  ) and detail  not  like '%<nofastfood>1</nofastfood>%' ");
        usort($this->_catlist, function ($a, $b) {
            return $a->order <=> $b->order;
        });

        $this->docpanel->catpan->catlist->Reload();
    }
    
    //список  заказов
    public function onDocRow($row) {
        $doc = $row->getDataItem();
        $doc = $doc->cast();
        $row->add(new ClickLink('docnumber', $this, 'OnDocViewClick'))->setValue($doc->document_number);
        $row->add(new Label('state', Document::getStateName($doc->state)));
        $row->add(new Label('delivery'))->setVisible(($doc->headerdata['delivery'] ??0) >0);

        $row->add(new Label('docamount', H::fa(($doc->payamount > 0) ? $doc->payamount : ($doc->amount > 0 ? $doc->amount : ""))));

        $row->add(new Label('author', $doc->username));
        $row->add(new Label('docnotes', $doc->notes));
        $row->add(new Label('tablenumber', $doc->headerdata['table']));
        $row->add(new Label('rtlist'));
        $time= H::ft($doc->headerdata['time']) ;
        
        if(date('Ymd') !=date('Ymd',$doc->headerdata['time'])) {
           $time= H::fdt($doc->headerdata['time']) ;   //не  сегодня
        }
        
        $row->add(new Label('doctime',$time));
        
        
        
        $t ="<table   style=\"font-size:smaller\"> " ;

        $tlist=  $doc->unpackDetails('detaildata')  ;

        foreach($tlist as $prod) {
            
            $status="";
            if($prod->foodstate==1 )   $status="В черзі";
            if($prod->foodstate==2 )   $status="Готується";
            if($prod->foodstate==3 )   $status="Готово";
            if($prod->foodstate==4 )   $status="Видано";
            $t .="<tr> " ;
            $t .="<td style=\"padding:2px\" >{$prod->itemname} </td>" ;
            $t .="<td style=\"padding:2px\" class=\"text-end\">". H::fa($prod->quantity) ."</td>" ;
         //   $t .="<td style=\"padding:2px\" class=\"text-end\">". H::fa($prod->price) ."</td>" ;
         //   $t .="<td style=\"padding:2px\" class=\"text-end\">". H::fa($prod->quantity * $prod->price) ."</td>" ;
            $t .=  ($prod->myself==1 ? "<td style=\"padding:2px\"> <i class=\"fa fa-bag-shopping\"></i>  </td>" : "<td style=\"padding:2px\">   </td>")    ;
            $t .="<td style=\"padding:2px\"  >{$status}</td>" ;
            $t .="</tr> " ;
        }

        $t .="</table> " ;

        $row->rtlist->setText($t, true);


        $row->add(new ClickLink('brpay', $this, 'OnStatus')) ;
        $row->add(new ClickLink('brprint', $this, 'OnStatus')) ;
        $row->add(new ClickLink('bredit', $this, 'OnStatus')) ;
        $row->add(new ClickLink('brclose', $this, 'OnStatus')) ;
        $row->add(new ClickLink('brrefuse', $this, 'OnStatus')) ;
        $row->add(new ClickLink('brrunner', $this, 'OnPrintRunner',true)) ;

        $row->brpay->setVisible(false);
        $row->brprint->setVisible(false);
        $row->brclose->setVisible(false);
        $row->brrefuse->setVisible(false);
        $row->bredit->setVisible(false);
        $row->brrunner->setVisible(false);


        $haspayment = $doc->hasPayments() ;
        $inprod = $doc->inProcess()  ;
        $hasstore = $doc->hasEntries()  ;

        if ($doc->state < 4 || $doc->state == Document::STATE_INPROCESS) {
            $row->bredit->setVisible(true);
            $row->brrefuse->setVisible(true);
        }

        if ($doc->payamount > $doc->payed && $doc->state > 4) { //к  оплате
            $row->brpay->setVisible(true);
        }
        if ($doc->payamount == $doc->payed && $hasstore) {
            $row->brclose->setVisible(true);
            $row->brprint->setVisible(false);
        }
        if ($haspayment) {
            $row->bredit->setVisible(false);
            $row->brprint->setVisible(false);
            $row->brrefuse->setVisible(false);
        }
        if ($haspayment== false && $doc->state>4 ) {
            $row->brprint->setVisible(true);
            $row->bredit->setVisible(true);
            $row->brrunner->setVisible(true);
             
        }
        
       
        
        
        if ($inprod) {
            $row->brclose->setVisible(false);
        }



        if ($doc->state == Document::STATE_READYTOSHIP
            || $doc->state == Document::STATE_DELIVERED
            || $doc->state == Document::STATE_CLOSED
            || $doc->state == Document::STATE_FAIL
            || $doc->state == Document::STATE_INSHIPMENT
        ) {
            $row->brpay->setVisible(false);
            $row->brclose->setVisible(false);
            $row->brrefuse->setVisible(false);
            $row->bredit->setVisible(false);
            $row->brprint->setVisible(false);
            $row->brrunner->setVisible(false);
        }
     
        if ($doc->state == Document::STATE_WP   ) {
            $row->brpay->setVisible(true);
            $row->brclose->setVisible(false);
            $row->brrefuse->setVisible(false);
            $row->bredit->setVisible(false);

        }

        $row->add(new ClickLink('checkfisc', $this, "onFisc"))->setVisible(($doc->headerdata['passfisc'] ?? 0) == 1) ;
        $row->add(new Label('checkfr' ))->setVisible(($doc->headerdata['passfisc'] ?? 0) == 1) ;
        $row->checkfr->setAttribute("onclick","fiscFR({$doc->document_id})")  ;
           
      
      
        if($doc->state <5) {
           $row->checkfisc->setVisible(false);
           $row->checkfr->setVisible(false);
        }
        if($this->_pos->usefisc != 1) {
           $row->checkfisc->setVisible(false);
        }
 
        if($this->_pos->usefreg != 1) {
           $row->checkfr->setVisible(false);
        }       

    }
    
    public function onDocRowOf($row) {
        $doc = $row->getDataItem();
        $doc = $doc->cast();
        $row->add(new ClickLink('docnumber_of', $this, 'OnDocViewClick'))->setValue($doc->document_number);
       
        $row->add(new Label('docamount_of', H::fa(($doc->payamount > 0) ? $doc->payamount : ($doc->amount > 0 ? $doc->amount : ""))));
        $row->add(new Label('state_of', Document::getStateName($doc->state)));
        $time= H::ft($doc->headerdata['time']) ;
        if(date('Ymd') !=date('Ymd',$doc->headerdata['time'])) {
           $time= H::fdt($doc->headerdata['time']) ;   //не  сегодня
        }
        $row->add(new Label('doctime_of',$time));
        $t ="<table   style=\"font-size:smaller\"> " ;

        $tlist=  $doc->unpackDetails('detaildata')  ;

        foreach($tlist as $prod) {
            
            $status="";
            if($prod->foodstate==1 )   $status="В черзі";
            if($prod->foodstate==2 )   $status="Готується";
            if($prod->foodstate==3 )   $status="Готово";
            if($prod->foodstate==4 )   $status="Видано";
            $t .="<tr> " ;
            $t .="<td style=\"padding:2px\" >{$prod->itemname} </td>" ;
            $t .="<td style=\"padding:2px\" class=\"text-end\">". H::fa($prod->quantity) ."</td>" ;
         //   $t .="<td style=\"padding:2px\" class=\"text-end\">". H::fa($prod->price) ."</td>" ;
         //   $t .="<td style=\"padding:2px\" class=\"text-end\">". H::fa($prod->quantity * $prod->price) ."</td>" ;
            $t .=  ($prod->myself==1 ? "<td style=\"padding:2px\"> <i class=\"fa fa-bag-shopping\"></i>  </td>" : "<td style=\"padding:2px\">   </td>")    ;
            $t .="<td style=\"padding:2px\"  >{$status}</td>" ;
            $t .="</tr> " ;
        }

        $t .="</table> " ;

        $row->add(new Label("rtlist_of",$t, true));
        $row->add(new Label("docnotes_of",$doc->notes))->setVisible(strlen($doc->notes)>0);
      
      
   $row->add(new ClickLink('brpay_of', $this, 'OnStatus')) ;
        $row->add(new ClickLink('brprint_of', $this, 'OnStatus')) ;
        $row->add(new ClickLink('bredit_of', $this, 'OnStatus')) ;
        $row->add(new ClickLink('brclose_of', $this, 'OnStatus')) ;

        $row->add(new ClickLink('brrunner_of', $this, 'OnPrintRunner',true)) ;

        $row->brpay_of->setVisible(false);
        $row->brprint_of->setVisible(false);
        $row->brclose_of->setVisible(false);

        $row->bredit_of->setVisible(false);
        $row->brrunner_of->setVisible(false);


        $haspayment = $doc->hasPayments() ;
        $inprod = $doc->inProcess()  ;
        $hasstore = $doc->hasEntries()  ;

        if ($doc->state < 4 || $doc->state == Document::STATE_INPROCESS) {
            $row->bredit_of->setVisible(true);

        }

        if ($doc->payamount > $doc->payed && $doc->state > 4) { //к  оплате
            $row->brpay_of->setVisible(true);
        }
        if ($doc->payamount == $doc->payed && $hasstore) {
            $row->brclose_of->setVisible(true);
            $row->brprint_of->setVisible(false);
        }
        if ($haspayment) {
            $row->bredit_of->setVisible(false);
            $row->brprint_of->setVisible(false);

        }
        if ($haspayment== false && $doc->state>4 ) {
            $row->brprint_of->setVisible(true);
             
        }
        
        if ( $doc->state>4 && $haspayment== false  ) {
           $row->brrunner_of->setVisible(true);
        }
        
        
        if ($inprod) {
            $row->brclose_of->setVisible(false);
        }



        if ($doc->state == Document::STATE_READYTOSHIP
            || $doc->state == Document::STATE_DELIVERED
            || $doc->state == Document::STATE_CLOSED
            || $doc->state == Document::STATE_FAIL
            || $doc->state == Document::STATE_INSHIPMENT
        ) {
            $row->brpay_of->setVisible(false);
            $row->brclose_of->setVisible(false);
           
            $row->bredit_of->setVisible(false);
            $row->brprint_of->setVisible(false);
            $row->brrunner_of->setVisible(false);
        }
     
        if ($doc->state == Document::STATE_WP   ) {
            $row->brpay_of->setVisible(true);
            $row->brclose_of->setVisible(false);


        }

      
      
    }
    
    public function updateorderlist($sender) {
        $conn = \ZDB\DB::getConnect();
        $where = " (state not in(9,17) or content like '%<passfisc>1</passfisc>%' ) and  document_date  >= " . $conn->DBDate(strtotime('-1 week'))    ;
        if ($sender instanceof Form) {
            $text = trim($sender->searchnumber->getText());
            $cust = $sender->searchcust->getKey();
            if ($cust > 0) {
                $where = "   customer_id=" . $cust;
            }
            if (strlen($text) > 0) {

                $where = "   document_number=" . Document::qstr($text);
            }


        }
        $where .= " and meta_name='OrderFood'   ";


        $this->_doclist = Document::find($where, ' document_id desc');
        $this->orderlistpan->orderlist->Reload();
        $this->orderlistpan->orderlist_of->Reload();
        $this->orderlistpan->statuspan->setVisible(false);
   

    }

    //категории
    public function onCatRow($row) {
        $cat = $row->getDataItem();
        $row->add(new Panel('catbtn'))->onClick($this, 'onCatBtnClick');
        $row->catbtn->add(new Label('catname', $cat->cat_name));
        $row->catbtn->add(new Image('catimage',   $cat->getImageUrl()));
    }
    
    private function calcitem($prod){
         $customer_id = $this->docpanel->listsform->customer->getKey()  ;
         $prod->price = $prod->getPriceEx(
            array(
              'pricetype'=>$this->_pricetype,
              'store'=>$this->_store,
              'customer'=>$customer_id)
        );

        $prod->pureprice = $prod->getPurePrice($this->_pricetype, $this->_store);

        $prod->disc=0;
        if($prod->price >0 && $prod->pureprice >0) {
            $prod->disc = number_format((1 - ($prod->price/($prod->pureprice)))*100, 1, '.', '') ;
        }
        if($prod->disc < 0) {
            $prod->disc=0;
        }

        if($prod->disc ==0 && $customer_id >0) {
            $c = Customer::load($customer_id) ;
            $d = $c->getDiscount();
            if($d >0) {
                $prod->disc = $d;
                $prod->price = H::fa($prod->pureprice - ($prod->pureprice*$d/100)) ;
            }
        }    
        
        
        return $prod; 
    }
    
    //товары                
    public function onProdRow($row) {
        //  $store_id = $this->setupform->store->getValue();
 
        $prod = $row->getDataItem();

        $prod = $this->calcitem($prod);

        $row->add(new Panel('prodbtn'))->onClick($this, 'onProdBtnClick');
        $row->prodbtn->add(new Label('prodname', $prod->itemname));
        $row->prodbtn->add(new Label('prodval', $prod->customsize));
        $row->prodbtn->add(new Label('prodprice', H::fa($prod->price)));
        $row->prodbtn->add(new Image('prodimage', $prod->getImageUrl()));
    }
    //вариации
    public function onProdVarRow($row) {
        
        $prod = $row->getDataItem();

        $prod = $this->calcitem($prod);

        $row->add(new Label('prodvarname', $prod->itemname));
        $row->add(new Label('prodvarprice', H::fa($prod->price)));
        $row->add(new ClickLink('prodvaradd',$this,'onAddProdVar' ));
     }

    //выбрана  группа
    public function onCatBtnClick($sender) {
        $cat = $sender->getOwner()->getDataItem();
        $catlist = Category::find(" cat_id in(select cat_id from  items where  disabled <>1  ) and detail  not  like '%<nofastfood>1</nofastfood>%' and   coalesce(parent_id,0)= " . $cat->cat_id, "cat_name");
        if (count($catlist) > 0) {
            $this->_catlist = $catlist;
            $this->docpanel->catpan->catlist->Reload();
        } else {
            $this->_prodlist = Item::find("disabled<>1  and  item_type in (1,4,5 )  and detail  not  like '%<isvarfood>1</isvarfood>%' and cat_id=" . $cat->cat_id);
            $this->docpanel->catpan->setVisible(false);
            $this->docpanel->prodpan->setVisible(true);
            $this->docpanel->prodpan->prodlist->Reload();
        }

    }

    // выбран  товар
    private function addItem($item) {

         
        $store_id = $this->setupform->store->getValue();

        $qty = $item->getQuantity($store_id);
        if ($qty <= 0 && $item->autoincome != 1) {

            $this->setWarn("Товару {$item->itemname} немає на складі");
        }

        $found=false;
        foreach($this->_itemlist as $i=>$it) {
            if($it->item_id==$item->item_id && intval($it->foodstate)==0) {
                $this->_itemlist[$i]->quantity++;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $item->myself = $this->_worktype == 0;
            if ($this->_tvars['packicon'] == 0) {
                $item->myself = 0;
            }
            $item->quantity = 1;
            $item->foodstate = 0;
            // $item->price = $item->getPrice($this->_pricetype, $this->_store);

            $item->forbar= $item->isforbar==1 ? 1:0;
            
  
            $this->_itemlist[] = $item;
        }

        $this->setSuccess("Позиція додана");
        $this->docpanel->listsform->itemlist->Reload();
        $this->docpanel->listsform->itemlist_of->Reload();
        $this->calcTotal(); 
    }
  
    public function onProdBtnClick($sender) {
        $item = $sender->getOwner()->getDataItem();
    
        if( count($item->foodvars ??[]) >0 ){

          $ids =  implode(',',$item->foodvars); 
          $this->_prodvarlist = Item::find("disabled<> 1 and item_id in ({$ids})","itemname");
         
          $this->docpanel->prodpan->setVisible(false);        

          $this->docpanel->varprodpan->setVisible(true);
          $this->docpanel->varprodpan->varprodlist->Reload();
  
          return;   
        }
    
        
        $this->addItem($item);


        $this->_catlist = Category::find(" cat_id in(select cat_id from  items where  disabled <>1  ) and detail  not  like '%<nofastfood>1</nofastfood>%' ");
        usort($this->_catlist, function ($a, $b) {
            return $a->order <=> $b->order;
        });
        $this->docpanel->catpan->catlist->Reload();

        $this->docpanel->catpan->setVisible(true);
        $this->docpanel->prodpan->setVisible(false);
   
    }
    //добавить вариацию
    public function onAddProdVar($sender) {
        $item = $sender->getOwner()->getDataItem();
      
        $this->addItem($item);

      
        $this->docpanel->catpan->catlist->Reload();
              
        $this->docpanel->catpan->setVisible(true);
        $this->docpanel->prodpan->setVisible(false);
        $this->docpanel->varprodpan->setVisible(false);
          
        
    }
    //закончить  добавление  товаров
    public function onStopCat($sender) {

        $this->docpanel->listsform->setVisible(true);
        $this->docpanel->navform->setVisible(true);
        $this->docpanel->catpan->setVisible(false);
        $this->docpanel->prodpan->setVisible(false);
        $this->docpanel->listsform->itemlist->Reload();
        $this->calcTotal();
    }
 
    public function onStopVar($sender) {
        $this->docpanel->varprodpan->setVisible(false);
        $this->docpanel->prodpan->setVisible(true);
        
    }

    public function addcodeOnClick($sender) {
        $code = trim($this->docpanel->navform->barcode->getText());
        if ($code == '') {
            return;
        }
        $this->docpanel->navform->barcode->setText('');
        $store_id = $this->setupform->store->getValue();

        $item = Item::findBarCode($code,$store_id);
        if ($item == null) {
            foreach ($this->_itemlist as $ri => $_item) {
                if ($_item->item_id == $item->item_id) {
                    $this->_itemlist[$ri]->quantity += 1;
                    $this->docpanel->listsform->itemlist->Reload();
                    $this->docpanel->listsform->itemlist_of->Reload();
                    $this->calcTotal();
                    return;
                }
            }
        }


       

        $code_ = Item::qstr($code);
        $item = Item::getFirst(" disabled = 0 and item_id in(select item_id from store_stock where store_id={$store_id}) and   (item_code = {$code_} or bar_code = {$code_})");

        if ($item == null) {

            $this->setWarn("Товар з кодом `{$code}` не знайдено");
            return;
        }


        $qty = $item->getQuantity($store_id);
        if ($qty <= 0) {

            $this->setWarn("Товару {$item->itemname} немає на складі");
        }


        $price = $item->getPrice($this->_pricetype, $store_id);
        $item->price = $price;
        $pureprice = $item->getPurePrice($this->_pricetype, $store_id);
        $item->pureprice = $pureprice;
        $item->disc=0;
        if($item->price >0 && $item->pureprice >0) {
            $item->disc = number_format((1 - ($item->price/($item->pureprice)))*100, 1, '.', '') ;
        }
        if($item->disc < 0) {
            $item->disc=0;
        }

        $customer_id = $this->docpanel->listsform->customer->getKey()  ;

        if($item->disc ==0 && $customer_id >0) {
            $c = Customer::load($customer_id) ;
            $d = $c->getDiscount();
            if($d >0) {
                $item->disc = $d;
                $item->price = H::fa($item->pureprice - ($item->pureprice*$d/100)) ;

            }
        }


        $item->quantity = 1;
        $item->myself = $this->_worktype == 0;
        if ($this->_tvars['pack'] == false) {
            $item->myself = 0;
        }
        
        $item->forbar= $item->isforbar==1 ? 1:0;
        
        $this->_itemlist[] = $item;


        $this->docpanel->listsform->itemlist->Reload();
        $this->docpanel->listsform->itemlist_of->Reload();
        $this->calcTotal();


    }

    //список позиций
    public function onItemRow($row) {
        $item = $row->getDataItem();

        $row->add(new Label('itemname', $item->itemname));
        $row->add(new Label('item_code', $item->item_code));
        $qty = H::fqty($item->quantity) ;
        $row->add(new Label('qty', $qty));


        $row->add(new Label('disc',doubleval($item->disc)  ==0 ?"" : '-'. H::fa1($item->disc ??0)));
        $row->add(new Label('price', H::fa($item->price)));
        $row->add(new Label('amount', H::fa($item->price * $item->quantity)));
        $row->add(new ClickLink('myselfon', $this, 'onMyselfClick'))->setVisible($item->myself == 1);
        $row->add(new ClickLink('myselfoff', $this, 'onMyselfClick'))->setVisible($item->myself != 1);
        $row->add(new ClickLink('forbaron', $this, 'onForbarClick'))->setVisible($item->forbar == 1);
        $row->add(new ClickLink('forbaroff', $this, 'onForbarClick'))->setVisible($item->forbar != 1);
          
        $row->add(new ClickLink('qtymin'))->onClick($this, 'onQtyClick');
        $row->add(new ClickLink('qtyplus'))->onClick($this, 'onQtyClick');
        $row->add(new ClickLink('removeitem'))->onClick($this, 'onDelItemClick');
        $rowid =  array_search($item, $this->_itemlist, true);

        $row->add(new Label('qtyedit'))->setAttribute('onclick', "qtyedit({$rowid},{$qty})") ;




        $state="Новий";
        if ($item->foodstate == 1) {
            $state="В черзі";
        }
        if ($item->foodstate == 2) {
            $state="Готується";
        }
        if ($item->foodstate == 3) {
            $state="Готово";
        }
        if ($item->foodstate == 4) {
            $state="Видано";
        }
        $row->add(new Label('state', $state));

        if ($item->foodstate > 0) {
            $row->removeitem->setVisible(false);
            $row->myselfon->setVisible(false);
            $row->myselfoff->setVisible(false);
            $row->qtymin->setVisible(false);
            $row->qtyplus->setVisible(false);
            $row->qtyedit->setVisible(false);

        }    
        if ($item->foodstate ==1 ) {
            $row->removeitem->setVisible(true);
        }
        $stext='Додати...';
        $list=$item->aklist ?? '';
        if(strlen($list) > 0) {
          $stext = str_replace(",", ", ",$list)  ;
        }
        if(doubleval($item->excise)==0) $stext='';
        $row->add(new BookmarkableLink('editex'))->setText($stext) ;            
        $row->editex->setAttribute('onclick','showakform('. $item->item_id .','."'{$list}'"  .')') ;

    }
    
    public function onItemRowOf($row) {
        $item = $row->getDataItem();

        $row->add(new Label('itemname_of', $item->itemname));

        
        $qty = H::fqty($item->quantity) ;
        $row->add(new Label('qty_of', $qty));


        $row->add(new Label('price_of', H::fa($item->price)));
        $row->add(new Label('amount_of', H::fa($item->price * $item->quantity)));
        $row->add(new ClickLink('myselfon_of', $this, 'onMyselfClick'))->setVisible($item->myself == 1);
        $row->add(new ClickLink('myselfoff_of', $this, 'onMyselfClick'))->setVisible($item->myself != 1);
        $row->add(new ClickLink('forbaron_of', $this, 'onForbarClick'))->setVisible($item->forbar == 1);
        $row->add(new ClickLink('forbaroff_of', $this, 'onForbarClick'))->setVisible($item->forbar != 1);
          
        $row->add(new ClickLink('qtymin_of'))->onClick($this, 'onQtyClick');
        $row->add(new ClickLink('qtyplus_of'))->onClick($this, 'onQtyClick');
        $row->add(new ClickLink('removeitem_of'))->onClick($this, 'onDelItemClick');
        $rowid =  array_search($item, $this->_itemlist, true);

       


        $state="Новий";
        if ($item->foodstate == 1) {
            $state="В черзі";
        }
        if ($item->foodstate == 2) {
            $state="Готується";
        }
        if ($item->foodstate == 3) {
            $state="Готово";
        }
        if ($item->foodstate == 4) {
            $state="Видано";
        }
        $row->add(new Label('state_of', $state));

        if ($item->foodstate > 0) {
            $row->removeitem_of->setVisible(false);
            $row->myselfon_of->setVisible(false);
            $row->myselfoff_of->setVisible(false);
            $row->qtymin_of->setVisible(false);
            $row->qtyplus_of->setVisible(false);
           

        }    
        if ($item->foodstate ==1 ) {
            $row->removeitem_of->setVisible(true);
        }
       
      
    }
    
    public function onQtyClick($sender) {
        $item = $sender->getOwner()->getDataItem();
        if (strpos($sender->id, "qtyplus") === 0) {
            $item->quantity++;
        }
        if (strpos($sender->id, "qtymin") === 0 && $item->quantity > 1) {
            $item->quantity--;
        }

        $this->docpanel->listsform->itemlist->Reload();
        $this->docpanel->listsform->itemlist_of->Reload();
        $this->calcTotal();
    }

    //с собой
    public function onMyselfClick($sender) {
        $item = $sender->getOwner()->getDataItem();

        $item->myself = strpos($sender->id, "myselfon") === 0 ? 0 : 1;
        $this->docpanel->listsform->itemlist->Reload();
        $this->docpanel->listsform->itemlist_of->Reload();

    }
    //бар
    public function onForbarClick($sender) {
        $item = $sender->getOwner()->getDataItem();

        $item->forbar = strpos($sender->id, "forbaron") === 0 ? 0 : 1;
               
        $this->docpanel->listsform->itemlist->Reload();
        $this->docpanel->listsform->itemlist_of->Reload();
        
         //запоминаем  последнее
      
        if($item->forbar != $item->isforbar) {
            $it = Item::load($item->item_id) ;
            $it->isforbar = $item->forbar;
            $it->save();
        }    
        

    }
   
    public function onDelItemClick($sender) {
        $item = $sender->getOwner()->getDataItem();

        $rowid =  array_search($item, $this->_itemlist, true);

        $this->_itemlist = array_diff_key($this->_itemlist, array($rowid => $this->_itemlist[$rowid]));

        $this->docpanel->listsform->itemlist->Reload();
        $this->docpanel->listsform->itemlist_of->Reload();
        $this->calcTotal();
    }

    public function OnDocViewClick($sender) {

        $this->_doc = Document::load($sender->getOwner()->getDataItem()->document_id);
        $this->OnDocView();

    }

    public function OnDocView() {
        $this->orderlistpan->statuspan->setVisible(true);



        $this->orderlistpan->statuspan->docview->setDoc($this->_doc);
        $this->orderlistpan->orderlist->Reload(false);
        $this->orderlistpan->orderlist_of->Reload(false);

        $this->goAnkor('dankor');
    }

    public function onStatus($sender) {
        $this->_doc = Document::load($sender->getOwner()->getDataItem()->document_id);
        $this->_doc = $this->_doc->cast();
    
        $this->docpanel->billpan->setVisible(false);
       
        if (strpos($sender->id, 'bredit') === 0) {
            $this->orderlistpan->setVisible(false);
            $this->orderlistpan->statuspan->setVisible(false);
            $this->docpanel->setVisible(true);
            $this->docpanel->navform->setVisible(true);
            $this->docpanel->listsform->setVisible(true);
            $this->docpanel->listsform->clean();

            $this->docpanel->listsform->notes->setText($this->_doc->notes);
            $this->docpanel->listsform->table->setText($this->_doc->headerdata['table']);
            $this->docpanel->navform->promocode->setText($this->_doc->headerdata['promocode']);
            $this->docpanel->listsform->bonus->setText($this->_doc->headerdata['bonus']);
            $this->docpanel->listsform->totaldisc->setText($this->_doc->headerdata['totaldisc']);
            $this->docpanel->listsform->addcust->setVisible(false) ;
            $this->docpanel->listsform->cinfo->setVisible(true) ;

            $this->docpanel->listsform->execuser->setValue($this->_doc->user_id);
//            $this->docpanel->listsform->btopay->setVisible(true);
  
            if ($this->_doc->customer_id > 0) {
                $this->docpanel->listsform->customer->setKey($this->_doc->customer_id);
                $this->docpanel->listsform->customer->setText($this->_doc->customer_name);
                $this->OnChangeCustomer($this->docpanel->listsform->customer) ;
            }

            if (intval($this->_doc->headerdata['delivery']) > 0) {
                $this->docpanel->listsform->delivery->setValue($this->_doc->headerdata['delivery']);
                $this->OnDelivery($this->docpanel->listsform->delivery);
                $this->docpanel->listsform->address->setText($this->_doc->headerdata['ship_address']);
                $this->docpanel->listsform->contact->setText($this->_doc->headerdata['contact']);
                $this->docpanel->listsform->dt->setDate($this->_doc->headerdata['deltime']);
                $this->docpanel->listsform->time->setDateTime($this->_doc->headerdata['deltime']);

            }

            $this->_itemlist = $this->_doc->unpackDetails('detaildata');

            $this->docpanel->listsform->itemlist->Reload();
            $this->docpanel->listsform->itemlist_of->Reload();
            $this->calcTotal();
            return;
        }
        if (strpos($sender->id, 'brclose') === 0) {
            $this->_doc->updateStatus(Document::STATE_CLOSED);

        }
        if (strpos($sender->id, 'brrefuse') === 0) {
            $this->_doc->updateStatus(Document::STATE_FAIL);

        }
        if (strpos($sender->id, 'brprint') === 0) {
          //  $this->_doc->updateStatus(Document::STATE_WP);
            $this->docpanel->setVisible(true);

            $this->orderlistpan->statuspan->setVisible(false);
            $this->orderlistpan->setVisible(false);

            $this->docpanel->billpan->setVisible(true);
            $this->docpanel->listsform->setVisible(false);
            $this->docpanel->navform->setVisible(false);
            $check = $this->_doc->generatePosReport(false,true);

            $this->docpanel->billpan->billtext->setText($check, true);
              
            

        }
        if (strpos($sender->id, 'brpay') === 0) {

            $this->docpanel->setVisible(true);

            $this->orderlistpan->statuspan->setVisible(false);
            $this->orderlistpan->setVisible(false);

            $this->docpanel->payform->setVisible(true);
            $this->docpanel->listsform->setVisible(false);
            $this->docpanel->navform->setVisible(false);
            $this->docpanel->payform->clean();
            $amount = $this->_doc->payamount;
            $bonus = $this->_doc->headerdata["bonus"] ;
            $totaldisc = $this->_doc->headerdata["totaldisc"] ;
            $amount =  H::fa($amount - floatval($totaldisc)  - floatval($bonus)) ;


            $this->docpanel->payform->pfforpay->setText(H::fa($amount));

            $this->docpanel->payform->pfrest->setText(H::fa(0));
            $this->docpanel->payform->bbackitems->setVisible(false);
          
           
            return;
        }
        //   $this->orderlistpan->statuspan->setVisible(false);


        $this->updateorderlist(null);

    }

    public function calcTotal() {
        $amount = 0;
        $stval = 0;

        foreach ($this->_itemlist as $item) {
            $amount += H::fa($item->quantity * $item->price);
            
            $excise = doubleval($item->excise??0) ;          
            if($excise > 0) {
                $stval +=  $item->excisek() * $item->quantity * $item->price; 
            }            
        }
        
        $code= trim($this->docpanel->navform->promocode->getText());
        if($code != '') {
            $r = \App\Entity\PromoCode::check($code,$this->docpanel->listsform->customer->getKey())  ;
            if($r == ''){
                $p = \App\Entity\PromoCode::findByCode($code);
                $disc = doubleval($p->disc );
                $discf = doubleval($p->discf );
                 
                if($disc >0)  {
                    $td = H::fa( $amount * ($p->disc/100) );
                    $this->docpanel->listsform->totaldisc->setText($td);
                }  
                if($discf > 0) {
                    if( $amount < $discf  ) {
                        $discf = $amount;
                    }
                    $this->docpanel->listsform->totaldisc->setText($discf);                       
                }      
            }
        }         
        
        $this->docpanel->listsform->totalamount->setText(H::fa($amount));
        $this->docpanel->listsform->totalamount_of->setText(H::fa($amount));


        if($this->_doc != 0 && $stval > 0 ) {
            $this->_doc->setHD('exciseval', H::fa($stval )); 
        }


    }

    public function OnAutoCustomer($sender) {
        return \App\Entity\Customer::getList($sender->getText(), 1);
    }

    // в   доставку
    public function todelOnClick($sender) {
        $this->_doc->headerdata['delivery'] = $this->docpanel->listsform->delivery->getValue();
        $this->_doc->headerdata['delivery_name'] = $this->docpanel->listsform->delivery->getValueName();
        $this->_doc->headerdata['ship_address'] = trim($this->docpanel->listsform->address->getText());
        $this->_doc->headerdata['contact'] = trim($this->docpanel->listsform->contact->getText());
        $dt = $this->docpanel->listsform->dt->getDate();
        $this->_doc->headerdata['deltime'] = $this->docpanel->listsform->time->getDateTime($dt);
        if ($this->_doc->headerdata['delivery'] > 1 && $this->_doc->headerdata['ship_address'] == "") {
            $this->setError('Введіть адресу');
            return;
        }
        if ($this->_doc->headerdata['delivery'] > 0 && $this->_doc->headerdata['contact'] == "") {
            $this->setError('Введіть контактні дані');
            return;
        }

        if ($this->createdoc() == false) {
            return;
        }
        if ($this->_worktype == 0) {
            $this->_doc->updateStatus(Document::STATE_READYTOSHIP);
            $conn = \ZDB\DB::getConnect();
            $conn->BeginTrans();
            //списываем  со  склада
            try {
                $this->_doc = $this->_doc->cast();

                $this->_doc->DoStore();
                $this->_doc->save();

                $conn->CommitTrans();
            } catch(\Throwable $ee) {
                global $logger;
                $conn->RollbackTrans();
                $this->setErrorTopPage($ee->getMessage());

                $logger->error($ee->getMessage() . " Документ " . $this->_doc->meta_desc);
                return;
            }

            $n = new \App\Entity\Notify();
            $n->user_id = \App\Entity\Notify::DELIV;
            $n->dateshow = time();
            $n->message = serialize(array('document_id' => $this->_doc->document_id));

            $n->save();
            $this->setInfo('Відправлено в доставку');

        } else {  //в  производство
            $this->toprod()  ;

        }

        $this->onNewOrder();
    }

    // в  производство
    public function toprodOnClick($sender) {
        $this->docpanel->catpan->setVisible(false);
        $this->docpanel->prodpan->setVisible(false);
 
        $pass=  $this->docpanel->listsform->passprod->isChecked() ? 1:0;
        if($this->_tvars['diffbp']==1 && $this->_ct<1 && $pass ==0 )  {
            $this->setError('Не вказано тип чеку') ;
            return;
        }
        
        if ($this->createdoc() == false) {
            return;
        }
        $this->_doc->setHD('passprod',$pass) ;
       
 
        if($this->_tvars['diffbp']==1 && $pass == 0)  {
           $this->_doc->setHD('forbar',$this->_ct==2 ? 1:0) ;
        }
        $this->toprod()  ;
        
       // $this->onOrderList();
        $this->onOrderList(null);
    }

    private function toprod() {



        $n = new \App\Entity\Notify();
        $n->user_id = \App\Entity\Notify::ARMFOODPROD;
        $n->dateshow = time();
        $n->message = serialize(array('cmd' => 'update'));

        $inprod=0;
        foreach($this->_itemlist as $i=>$p) {
            
            
            
            if(intval($this->_itemlist[$i]->foodstate) ==0  ) {
                $this->_itemlist[$i]->foodstate = 1;
         
                 
                if($this->_doc->getHD('passprod',0)==1) {
                    $this->_itemlist[$i]->foodstate = -1 ;
                    continue;
                }
                if($this->_ct > 0) {
                    $this->_itemlist[$i]->forbar=$this->_ct ==2 ?1:0;
                }                
                $inprod++;
            }

        }

        
        
        $this->_doc->packDetails('detaildata', $this->_itemlist);
        $this->_doc->save();


        if($this->_doc->state < 4 || $this->_doc->state == 16) {
            $this->_doc->updateStatus(Document::STATE_INPROCESS);
            $n->message = serialize(array('cmd' => 'new','document_id'=>$this->_doc->document_id));

        }
        if($this->_doc->getHD('passprod',0)==1) {
            $this->setInfo('Відправлено');
            return ;
        }
        
        if($inprod==0) {
            $this->setWarn('Нема  позицій для виробництва') ;
            return;
        }
       
        
        
        $n->save();



        $this->setInfo('Відправлено у виробництво');

    }
   
    // сохранить
    public function tosaveOnClick($sender) {
        $this->docpanel->catpan->setVisible(false);
        $this->docpanel->prodpan->setVisible(false);
 
        if($this->_doc instanceof Document) {
            if($this->_doc->hasPayments()  || $this->_doc->hasEntries()  ){
                $this->setError("У документа  вже є проводки") ;
                return;
            }    
        }
        

        if ($this->createdoc() == false) {
            return;
        }

   
    
       
    $this->_doc->updateStatus(Document::STATE_SHIFTED);

        
   
     //   $this->_doc->save();


        $this->onNewOrder();
    }

    //к  оплате
    public function topayOnClick($sender) {
         $this->docpanel->catpan->setVisible(false);
         $this->docpanel->prodpan->setVisible(false);
         $pass=  $this->docpanel->listsform->passprod->isChecked() ? 1:0;
      
         if($this->_tvars['diffbp']==1 && $this->_ct<1 && $pass ==0 )  {
            $this->setError('Не вказано тип чеку') ;
            return;
        }
        if ($this->createdoc() == false) {
            return;
        }
        $pass=  $this->docpanel->listsform->passprod->isChecked() ? 1:0;
       
        if($this->_worktype>0){
            $this->_doc->setHD('passprod',$pass) ;
         
            if($this->_tvars['diffbp']==1  && $pass == 0)  {
               $this->_doc->setHD('forbar',$this->_ct==2 ? 1:0) ;
            }
            $this->toprod()  ; 
                 
        }
        
        $this->docpanel->payform->passfisc->setChecked(false);
      
        $this->docpanel->payform->setVisible(true);
        $this->docpanel->listsform->setVisible(false);
        $this->docpanel->navform->setVisible(false);
        $this->docpanel->payform->clean();

        $amount = $this->docpanel->listsform->totalamount->getText();

        $bonus = $this->docpanel->listsform->bonus->getText();
        $totaldisc = $this->docpanel->listsform->totaldisc->getText();
        $amount =  H::fa($amount - floatval($totaldisc)  - floatval($bonus)) ;


        $this->docpanel->payform->pfforpay->setText(H::fa($amount));
        $this->docpanel->payform->pfrest->setText(H::fa(0));
        $this->docpanel->payform->bbackitems->setVisible(true);

        
       
        $bonus = intval($this->docpanel->listsform->bonus->getText());
        $customer_id = $this->docpanel->listsform->customer->getKey();
        
        if ($bonus >0 && $customer_id > 0) {
            $c = Customer::load($customer_id) ;
            $b=$c->getBonus();
            if($bonus> $b) {
                $this->setError("У  контрагента  всього {$b} бонусів на рахунку");                
                return;
            }
           
        }
        if($amount == 0) {
            $this->setWarn("0 до сплати");  
            $this->docpanel->payform->passfisc->setChecked(true);
                          
        }
    }

  //Оплата
    public function payandcloseOnClick() {

        if ($this->_pt != 1 && $this->_pt != 2) {
            $this->setError("Не вказано спосіб оплати");
            return;
        }


        $conn = \ZDB\DB::getConnect();
        $conn->BeginTrans();


        try {
            $this->_doc = $this->_doc->cast();

            $this->_doc->payamount = $this->docpanel->payform->pfforpay->getText();

            $this->_doc->payed = doubleval($this->docpanel->payform->pfpayed->getText());
            $this->_doc->headerdata['exchange'] = $this->docpanel->payform->pfrest->getText();
            $this->_doc->headerdata['payed'] = $this->_doc->payed;
            $this->_doc->headerdata['exch2b'] = $this->docpanel->payform->pfexch2b->getText();
            $this->_doc->headerdata['paytype'] = $this->_pt;


            $this->_doc->headerdata['trans'] = $this->docpanel->payform->pftrans->getText();
            if ($this->_pt == 2) {
                $this->_doc->headerdata['payment'] = $this->setupform->beznal->getValue();
            } else {
                $this->_doc->headerdata['payment'] = $this->setupform->nal->getValue();
            }

            if ($this->_doc->payamount > $this->_doc->payed) {
                $this->setError("Недостатня сума");
                return;
            }

            if ($this->_doc->amount > 0 && $this->_doc->payamount > $this->_doc->payed && $this->_doc->customer_id == 0) {
                $this->setError("Якщо у борг або передоплата  має бути обраний контрагент");
                return;
            }

            if (doubleval($this->_doc->headerdata['bonus']) >0 && $this->_doc->customer_id == 0) {
                $this->setError("Якщо   нарахування бонусів має бути обраний контрагент");
                return;
            }
            if (doubleval($this->_doc->headerdata['bonus']) >0) {
                $c = Customer::load($this->_doc->customer_id);
                if($this->_doc->headerdata['bonus']  > $c->getBonus()) {
                    $this->setError("Недостатньо бонусів");
                    return;
                }


            }
            if (doubleval($this->_doc->headerdata['exch2b']) >0 && $this->_doc->customer_id == 0) {
                $this->setError("Якщо оплата бонусами має бути обраний контрагент");
                return;
            }

            $this->_doc->save();
            $this->_doc->DoStore();
            $this->_doc->DoPayment();

            // если оплачено
            if ($this->_doc->payamount <= $this->_doc->payed) {
              
                    $inprod = $this->_doc->checkStates([Document::STATE_INPROCESS]) ;//уже в  производстве
                    if($inprod==0) {
                      // $this->toprod()  ;
                    }
                
     
                if ($this->_worktype == 0  ) {
                    if ($this->_doc->state < 4) {
                        $this->_doc->updateStatus(Document::STATE_EXECUTED);
                    }

                    $this->_doc->updateStatus(Document::STATE_CLOSED);
                }
                if ($this->_worktype >0) {
                    $b=true;
                    foreach ($this->_doc->unpackDetails('detaildata') as $rowid=>$item) {
                        $fs = intval($item->foodstate);
                        if($fs < 4) {
                            $b = false;
                            break;
                        }
                    }

                    if($b) {
                        $this->_doc->updateStatus(Document::STATE_CLOSED);
                    }

                }
             
                
            }
           
            if ($this->_doc->payamount > $this->_doc->payed ) {
            //   $this->_doc->updateStatus(Document::STATE_WP);
              
            }            

            
           
            
            if ($this->_doc->payamount <= $this->_doc->payed) {
                 if($this->_pos->usefreg == 1) {
                    $this->_doc->headerdata["passfisc"] = 1;
                    $this->_doc->save();
                 }       
                
                //фискализация    
                if($this->_pos->usefisc == 1  && strlen($this->_doc->headerdata["fiscalnumber"] ??'') ==0){
                    if( $this->docpanel->payform->passfisc->isChecked()) {
                        $this->_doc->headerdata["passfisc"]  = 1;
                    } else {     
                        $this->_doc->headerdata["passfisc"]  = 0;
                        
                        if( $this->_tvars['checkbox'] == true) {

                            $cb = new  \App\Modules\CB\CheckBox($this->_pos->cbkey, $this->_pos->cbpin) ;
                            $ret = $cb->Check($this->_doc) ;

                            if(is_array($ret)) {
                                $this->_doc->headerdata["fiscalnumber"] = $ret['fiscnumber'];
                                $this->_doc->headerdata["tax_url"] = $ret['tax_url'];
                                $this->_doc->headerdata["checkbox"] = $ret['checkid'];
                            } else {
                                throw new \Exception($ret);
                            }

                        }
                        if( $this->_tvars['vkassa'] == true) {
                            $vk = new  \App\Modules\VK\VK($this->_pos->vktoken) ;
                            $ret = $vk->Check($this->_doc) ;

                            if(is_array($ret)) {
                                $this->_doc->headerdata["fiscalnumber"] = $ret['fiscnumber'];
                                $this->_doc->headerdata["tax_url"] = $ret['tax_url'];
                                $this->_doc->headerdata["vkassa"] = $ret['checkid'];
                                           
                            } else {
                                throw new \Exception($ret);
                            }         
                        }
                        if( $this->_tvars['ppo'] == true) {
                            $this->_doc->headerdata["fiscalnumberpos"]  =  $this->_pos->fiscalnumber;


                            $ret = \App\Modules\PPO\PPOHelper::check($this->_doc);
                            if ($ret['success'] == false && $ret['doclocnumber'] > 0) {
                                //повторяем для  нового номера
                                $this->_pos->fiscdocnumber = $ret['doclocnumber'];
                                $this->_pos->save();
                                $ret = \App\Modules\PPO\PPOHelper::check($this->_doc);
                            }
                            if ($ret['success'] == false) {

                                throw new \Exception($ret['data']);
                            } else {

                                if ($ret['docnumber'] > 0) {
                                    $this->_pos->fiscdocnumber = $ret['doclocnumber'] + 1;
                                    $this->_pos->save();
                                    $this->_doc->headerdata["fiscalnumber"] = $ret['docnumber'];
                                } else {

                                    throw new \Exception("Не повернено фіскальний номер");
                                }
                            }
                        }
                       
                    }
                }
                $this->_doc->save();     

            }
 
            $conn->CommitTrans();

        } catch(\Throwable $ee) {
            global $logger;
            $conn->RollbackTrans();
            $this->setErrorTopPage($ee->getMessage());

            $logger->error($ee->getMessage() . " Документ " . $this->_doc->meta_desc);
            return;
        }

        $check = $this->_doc->generatePosReport();

        $this->docpanel->checkpan->checktext->setText($check, true);
        $this->docpanel->checkpan->setVisible(true);
        $this->docpanel->payform->setVisible(false);
        if($this->_pos->usefreg == 1   ) {
           $this->addJavaScript("fiscFR({$this->_doc->document_id})",true) ;
        }         
    }
    
    public function tosaveakOnClick($sender) {
        $id=$this->docpanel->listsform->akitemid->getText() ;
        $list=$this->docpanel->listsform->aklist->getText() ;
        $pass=$this->docpanel->listsform->akpass->isChecked() ? 1:0 ;
        if($pass==1)  $list="";
        $this->docpanel->listsform->akpass->setChecked(false) ;
        foreach($this->_itemlist as $i=>$item) {
           if($item->item_id== $id) {
              $list= str_replace("\r","",str_replace("\n",",",$list))  ;
              $this->_itemlist[$i]->aklist= $list ;
              $this->_itemlist[$i]->akpass=$pass;
              $this->docpanel->listsform->itemlist->Reload();    
              $this->docpanel->listsform->itemlist_of->Reload();    
              $stlst= explode(",",$list) ;
              if(is_array($stlst) && count($stlst)>0) {
                  foreach($stlst as $st) {
                      if(trim($st)=='')  continue;
                      if(\App\Entity\Excise::checkFormat($st) ==false){
                         $this->setWarn("Невірний формат марки " . $st);
                         return; 
                      }
                      $exists=\App\Entity\Excise::checkUsed($st) ;
                      if($exists != null){
                         $this->setWarn("Марка вже використана в   " . $exists->document_number);
                         return; 
                      }
                  }
                  if(count($stlst)  !=  count(array_unique($stlst) ) ) {
                     $this->setWarn("Марки дублюються" );
                     return;  
                  }           
                  
                  if(count($stlst)  !=  $item->quantity) {
                     $this->setWarn("Кількість марок не  відповідає  кількості в  позиції " );
                     return;  
                  }
              }
              
              return;
           }
         
        }
               
    }
    
    public function editqtyOnClick($sender) {
        $qty =  $this->docpanel->listsform->editqtyq->getText();
        $id  =  $this->docpanel->listsform->editqtyi->getText();
        $this->_itemlist[$id]->quantity = H::fqty($qty);
        $this->docpanel->listsform->itemlist->Reload();
        $this->docpanel->listsform->itemlist_of->Reload();
        $this->calcTotal();

    }
  
    public function backItemsOnClick($sender) {
        $this->docpanel->listsform->setVisible(true);
        $this->docpanel->navform->setVisible(true);
        $this->docpanel->payform->setVisible(false);

    }

    public function createdoc() {
        $common = System::getOptions("common");
  
        $idnew = $this->_doc->document_id == 0;

        if (count($this->_itemlist) == 0) {
            $this->setError('Не введено позиції');
            return false;
        }
        if ($idnew) {
            $this->_doc->document_number = $this->_doc->nextNumber();
           
            if (false == $this->_doc->checkUniqueNumber()) {
                $next = $this->_doc->nextNumber();
                $this->_doc->document_number = $next;
                if (strlen($next) == 0) {
                    $this->setError('Не створено унікальний номер документа');
                    return false;
                }
            }
        }

          
        $execuser = $this->docpanel->listsform->execuser->getValue() ;
        if($execuser >0) {
            $this->_doc->user_id = $execuser;
        }

        $this->_doc->headerdata['arm'] = 1;
        $this->_doc->document_date = time();
        $this->_doc->headerdata['time'] = time();
        $this->_doc->headerdata['table'] = $this->docpanel->listsform->table->getText();
   
        if($this->_tvars['tables']==1  && intval($this->_doc->headerdata['table']) ==0  ) {
            $this->setError('Не вказано номер  столу');
            return false;
        }
          
        
        
        $this->_doc->headerdata['contact'] = $this->docpanel->listsform->contact->getText();
        $this->_doc->notes = $this->docpanel->listsform->notes->getText();
        $this->_doc->customer_id = $this->docpanel->listsform->customer->getKey();
        if ($this->_doc->customer_id > 0) {
            $customer = Customer::load($this->_doc->customer_id);
            $this->_doc->headerdata['customer_name'] = $this->docpanel->listsform->customer->getText() . ' ' . $customer->phone;
        }

        $this->_doc->headerdata['pos'] = $this->_pos->pos_id;
        $this->_doc->headerdata['pos_name'] = $this->_pos->pos_name;
        $this->_doc->headerdata['store'] = $this->_store;
        $this->_doc->headerdata['pricetype'] = $this->_pricetype;

        $frases =  \App\Util::splitText(\App\System::getOption('common','checkslogan') )   ;
        if(count($frases) >0) {
            $i=  rand(0, count($frases) -1)  ;
            $this->_doc->headerdata['checkslogan']   =   $frases[$i];
        }      
        $this->_doc->username = System::getUser()->username;

        $firm = H::getFirmData( );
        $this->_doc->headerdata["firm_name"] = $firm['firm_name'];
        $this->_doc->headerdata["inn"] = $firm['inn'];
        $this->_doc->headerdata["address"] = $firm['address'];
        $this->_doc->headerdata["phone"] = $firm['phone'];
        $this->_doc->headerdata["promocode"] = $this->docpanel->navform->promocode->getText();
        $this->_doc->headerdata["totaldisc"] = $this->docpanel->listsform->totaldisc->getText();
        $this->_doc->headerdata["bonus"] = $this->docpanel->listsform->bonus->getText();

        if($this->_doc->customer_id==0  && $this->_doc->headerdata["bonus"] >0   ) {
            $this->setError('Якщо  бонуси має бути вибраний  контрагент');
            return false;
        }
        
        $this->_doc->packDetails('detaildata', $this->_itemlist);
        $this->_doc->amount = $this->docpanel->listsform->totalamount->getText();
        $this->_doc->payamount = $this->_doc->amount;


        $this->_doc->save();

        if ($idnew) {
            $this->_doc->updateStatus(Document::STATE_NEW);
        }


        return true;
    }

    //добавление нового контрагента
    public function addcustOnClick($sender) {
        $this->editcust->setVisible(true);
        $this->docpanel->listsform->setVisible(false);

        $this->editcust->editcustname->setText('');

        $this->editcust->editphone->setText('');
    }

    public function savecustOnClick($sender) {
        $custname = trim($this->editcust->editcustname->getText());
        if (strlen($custname) == 0) {
            $this->setError("Не введено назву");
            return;
        }
        $cust = new Customer();
        $cust->customer_name = $custname;

        $cust->phone = $this->editcust->editphone->getText();
        $cust->phone = \App\Util::handlePhone($cust->phone);

        if (strlen($cust->phone) > 0 && strlen($cust->phone) != H::PhoneL()) {
            $this->setError("");
            $this->setError("Довжина номера телефона повинна бути ".\App\Helper::PhoneL()." цифр");
            return;
        }

        $c = Customer::getByPhone($cust->phone);
        if ($c != null) {
            if ($c->customer_id != $cust->customer_id) {

                $this->setError("Вже існує контрагент з таким телефоном");
                return;
            }
        }
        $cust->type = Customer::TYPE_BAYER;
        $cust->save();
        $this->docpanel->listsform->customer->setText($cust->customer_name);
        $this->docpanel->listsform->customer->setKey($cust->customer_id);

        $this->editcust->setVisible(false);
        $this->docpanel->listsform->setVisible(true);

    }

    public function cancelcustOnClick($sender) {
        $this->editcust->setVisible(false);
        $this->docpanel->listsform->setVisible(true);
    }

    public function OnChangeCustomer($sender) {

        $this->docpanel->listsform->custinfo->setText('');

        $customer_id = $sender->getKey();
        if ($customer_id > 0) {
            $customer = Customer::load($customer_id);
            if ("" == trim($this->docpanel->listsform->address->getText())) {
                $this->docpanel->listsform->address->setText($customer->address);
            }
            if ("" == trim($this->docpanel->listsform->contact->getText())) {
                $this->docpanel->listsform->contact->setText($customer->phone);
            }
          
            if ("" == trim($this->docpanel->listsform->contact->getText())) {

                $this->docpanel->listsform->contact->setText($customer->customer_name . ', ' . $customer->phone);
            }
            $d = $customer->getDiscount();
            if($d >0) {
                $this->docpanel->listsform->custinfo->setText("Знижка {$d}%");
            } else {
                $b= $customer->getBonus();
                if($b>0) {
                    $this->docpanel->listsform->custinfo->setText("Бонусів {$b}");
                }
            }


            if($d > 0) {

                foreach($this->_itemlist as $it) {
                    if($it->disc == 0) {

                        $it->disc = $d;
                        $it->price = H::fa($it->pureprice - ($it->pureprice*$d/100)) ;
                    }

                }

                $this->docpanel->listsform->itemlist->Reload();
                $this->docpanel->listsform->itemlist_of->Reload();
                $this->calcTotal();
            }
            $this->docpanel->listsform->addcust->setVisible(false) ;
            $this->docpanel->listsform->cinfo->setVisible(true) ;
            $this->docpanel->listsform->cinfo->setAttribute('onclick', "customerInfo({$customer_id});") ;


        } else {
            return;
        }


    }

    public function getMessages($args, $post) {

        $tables=[];
        $cntorder = 0;
        $cntprod = 0;
        $mlist = \App\Entity\Notify::find("checked <> 1 and user_id=" . \App\Entity\Notify::ARMFOOD);
        foreach ($mlist as $n) {             
            $msg = @unserialize($n->message);
            if(($msg['document_id'] ??0) >0) {
                $doc = Document::load(intval($msg['document_id']));

                if ($doc->state == Document::STATE_NEW) {
                    $cntorder++;
                } 
            }
            if(($msg['tableno'] ??0) >0) {
                $tables[] = $msg['tableno'];
            }
        }

        \App\Entity\Notify::markRead(\App\Entity\Notify::ARMFOOD);

       
        if($cntorder>0) {
           return $this->jsonOK(array( 'cntorder' => $cntorder));               

          
        }
        if(count($tables) > 0 ) {
           $msg = implode(', ',$tables)  ;
           return $this->jsonOK(array( 'tableno' => $msg));               

        }
        return $this->jsonOK();  

      
    }

    public function getProdItems($args, $post=null) {
        $itemlist = [];
        $of="";
        if($this->_tvars['modeof']==1) {
          $of = " and user_id=".\App\System::getUser()->user_id;    
        }
        foreach(Document::findYield(" meta_name='OrderFood' {$of} and  state=". Document::STATE_INPROCESS, 'document_id desc') as $doc) {
            foreach ($doc->unpackDetails('detaildata') as $rowid=>$item) {
                $fs = intval($item->foodstate);
                if($fs==3) {
                    $itemlist[] = array(
                       'name'=>$item->itemname,
                       'table'=>$doc->headerdata['table'] ?? '',
                       'document_id'=>$doc->document_id,
                       'rowid'=>$rowid,
                       'ordern' =>$doc->document_number
                    );
                }

            }
        }

        return $this->jsonOK($itemlist);  
        
    }

    public function OnPrint($sender) {


        if(intval(\App\System::getUser()->prtype) == 0) {


            $this->addAjaxResponse("  $('#checktext').printThis() ");

            return;
        }

        try {
            $doc = $this->_doc->cast();
            $xml = $doc->generatePosReport(true);

            $buf = \App\Printer::xml2comm($xml);
            $b = json_encode($buf) ;

            $this->addAjaxResponse("  sendPS('{$b}') ");
        } catch(\Exception $e) {
            $message = $e->getMessage()  ;
            $message = str_replace(";", "`", $message)  ;
            $this->addAjaxResponse(" toastr.error( '{$message}' )         ");

        }

    }

    public function OnPrintBill($sender) {


        if(intval(\App\System::getUser()->prtype) == 0) {


            $this->addAjaxResponse("  $('#billtext').printThis() ");

            return;
        }

        try {
            $doc = $this->_doc->cast();
            $xml = $doc->generatePosReport(true,true);

            $buf = \App\Printer::xml2comm($xml);
            $b = json_encode($buf) ;

            $this->addAjaxResponse("  sendPS('{$b}') ");
        } catch(\Exception $e) {
            $message = $e->getMessage()  ;
            $message = str_replace(";", "`", $message)  ;
            $this->addAjaxResponse(" toastr.error( '{$message}' )         ");

        }

    }
  
    public function OnPrintRunner($sender) {
        $printer = \App\System::getOptions('printer') ;
        $user = \App\System::getUser() ;

        $doc = $sender->getOwner()->getDataItem();
        $header = [];
        
        $header['document_number']    =  $doc->document_number   ;
        $header['time']    =  H::ft($doc->headerdata['time']) ;
        $header['table']   =  $doc->headerdata['table'] ;
        $header['notes']   =  $doc->notes ;
        $header['detail']  =  [];
        foreach ($doc->unpackDetails('detaildata') as $item) {
            if( intval( $item->foodstate) > 1)  {
                continue;
            }
            $name = strlen($item->shortname) > 0 ? $item->shortname : $item->itemname;

            $header['detail'] [] = array(
                "myself" => $item->myself ?' З собою':'',
                "itemname" => $name,
                "qty"   => H::fqty($item->quantity)
                
            );
        }        
        if(count($header['detail']) == 0) {
            $this->addAjaxResponse(" toastr.warning( 'Всі позиції вже в роботі' )         ");
            return;   
        }
        if(intval($user->prtype) == 0) {
  
            $report = new \App\Report('runner.tpl');
            $html =  $report->generate($header);                  

            
            if($user->usemobileprinter == 1) {
                \App\Session::getSession()->printform =  $html;

                $this->addAjaxResponse("   window.open('/index.php?p=App/Pages/ShowReport&arg=print')");
            } else {
                $this->addAjaxResponse("  $('#rtag').html('{$html}') ; openModal('prform')  ");
            }            
            
            

            return;
        }
       
        try {
            $buf=[];
            if(intval($user->prtype) == 1) {
                
                $report = new \App\Report('runner_ps.tpl');
            
                $html =  $report->generate($header);              
                
                $buf = \App\Printer::xml2comm($html);
            }
           
            $b = json_encode($buf) ;
            $this->addAjaxResponse(" sendPS('{$b}') ");

        } catch(\Exception $e) {
            $message = $e->getMessage()  ;
            $message = str_replace(";", "`", $message)  ;
            $this->addAjaxResponse(" toastr.error( '{$message}' )         ");

        }       
    }  
    
    //фискализация
    public function OnOpenShift($sender) {
 
        if($this->_tvars['checkbox'] == true) {


            $cb = new  \App\Modules\CB\CheckBox($this->_pos->cbkey, $this->_pos->cbpin) ;
            $ret = $cb->OpenShift() ;

            if($ret === true) {
                $this->setSuccess("Зміна відкрита");
            } else {
                $this->setError($ret);
            }

          if($this->_pos->autoshift >0){
                $task = new  \App\Entity\CronTask()  ;
                $task->tasktype = \App\Entity\CronTask::TYPE_AUTOSHIFT;
                $t =   strtotime(  date('Y-m-d ') .  $this->_pos->autoshift.':00' );  
                  
                $task->starton=$t;
                $task->taskdata= serialize(array(
                       'pos_id'=>$this->_pos->pos_id, 
                       'type'=>'cb' 
       
                    ));         
                $task->save();
                    
            } 

            return  ;
        }
         if($this->_tvars['vkassa'] == true) {


            $vk = new  \App\Modules\VK\VK($this->_pos->vktoken) ;
            $ret = $vk->OpenShift() ;

            if($ret === true) {
                $this->setSuccess("Зміна відкрита");
            } else {
                $this->setError($ret);
            }
            if($this->_pos->autoshift >0){
                $task = new  \App\Entity\CronTask()  ;
                $task->tasktype = \App\Entity\CronTask::TYPE_AUTOSHIFT;
                $t =   strtotime(  date('Y-m-d ') .  $this->_pos->autoshift.':00' );  
                 
                $task->starton=$t;
                $task->taskdata= serialize(array(
                       'pos_id'=>$this->_pos->pos_id, 
                       'type'=>'vk' 
       
                    ));         
                $task->save();
                    
            }  


            return;
        }

        $ret = \App\Modules\PPO\PPOHelper::shift($this->_pos->pos_id, true);
        if ($ret['success'] == false && $ret['doclocnumber'] > 0) {
            //повторяем для  нового номера
            $this->_pos->fiscdocnumber = $ret['doclocnumber'];
            $this->_pos->save();
            $ret = \App\Modules\PPO\PPOHelper::shift($this->_pos->pos_id, true);
        }
        if ($ret['success'] == false) {
            $this->setErrorTopPage($ret['data']);
            return false;
        } else {
            $this->setSuccess("Зміна відкрита");
            if ($ret['doclocnumber'] > 0) {
                $this->_pos->fiscdocnumber = $ret['doclocnumber'] + 1;
                $this->_pos->save();

            }
            \App\Modules\PPO\PPOHelper::clearStat($this->_pos->pos_id);
            
            
            if($this->_pos->autoshift >0){
                $task = new  \App\Entity\CronTask()  ;
                $task->tasktype = \App\Entity\CronTask::TYPE_AUTOSHIFT;
                $t =   strtotime(  date('Y-m-d ') .  $this->_pos->autoshift.':00' );  
                 
                $task->starton=$t;
                $task->taskdata= serialize(array(
                       'pos_id'=>$this->_pos->pos_id, 
                       'type'=>'ppro' 
       
                    ));         
                $task->save();
                    
            }            
        }


        $this->_pos->save();
        return  ;
    }

    public function OnCloseShift($sender) {

        if($this->_tvars['checkbox'] == true) {

            $cb = new  \App\Modules\CB\CheckBox($this->_pos->cbkey, $this->_pos->cbpin) ;
            $ret = $cb->CloseShift() ;

            if($ret === true) {
                $this->setSuccess("Зміна закрита");
            } else {
                $this->setError($ret);
            }

            return;
        }
        if($this->_tvars['vkassa'] == true) {

            $vk = new  \App\Modules\VK\VK($this->_pos->vktoken) ;
            $ret = $vk->CloseShift() ;

            if($ret === true) {
                $this->setSuccess("Зміна закрита");
            } else {
                $this->setError($ret);
            }

            return;
        }

        $ret = $this->zform();
        if ($ret == true) {
            $this->closeshift();
        }
    }

    public function zform() {

      
        $ret = \App\Modules\PPO\PPOHelper::zform($this->_pos->pos_id );
        if (strpos($ret['data'], 'ZRepAlreadyRegistered')) {
            return true;
        }
        if ($ret['success'] == false && $ret['doclocnumber'] > 0) {
            //повторяем для  нового номера
            $this->_pos->fiscdocnumber = $ret['doclocnumber'];
            $this->_pos->save();
            $ret = \App\Modules\PPO\PPOHelper::zform($this->_pos->pos_id );
        }
        if ($ret['success'] == false) {
            $this->setErrorTopPage($ret['data']);
            return false;
        } else {

            if ($ret['doclocnumber'] > 0) {
                $this->_pos->fiscdocnumber = $ret['doclocnumber'] + 1;
                $this->_pos->save();
            } else {
                $this->setError("Не повернено фіскальний номер");
                return;
            }
        }


        return true;
    }

    public function closeshift() {
        $ret = \App\Modules\PPO\PPOHelper::shift($this->_pos->pos_id, false);
        if ($ret['success'] == false && $ret['doclocnumber'] > 0) {
            //повторяем для  нового номера
            $this->_pos->fiscdocnumber = $ret['doclocnumber'];
            $this->_pos->save();
            $ret = \App\Modules\PPO\PPOHelper::shift($this->_pos->pos_id, false);
        }
        if ($ret['success'] == false) {
            $this->setErrorTopPage($ret['data']);
            return false;
        } else {
            
               $this->setSuccess("Зміна закрита");    
          
            if ($ret['doclocnumber'] > 0) {
                $this->_pos->fiscdocnumber = $ret['doclocnumber'] + 1;
                $this->_pos->save();
            }
            \App\Modules\PPO\PPOHelper::clearStat($this->_pos->pos_id);
        }


        return true;
    }
    
    public function onFisc($sender) {

        $doc =  $sender->getOwner()->getDataItem();
           $conn = \ZDB\DB::getConnect();
        $conn->BeginTrans();
        try {

        if($this->_tvars['checkbox'] == true) {

            $cb = new  \App\Modules\CB\CheckBox($this->_pos->cbkey, $this->_pos->cbpin) ;
            $ret = $cb->Check($doc) ;

            if(is_array($ret)) {
                $doc->headerdata["fiscalnumber"] = $ret['fiscnumber'];
                $doc->headerdata["tax_url"] = $ret['tax_url'];
                $doc->headerdata["checkbox"] = $ret['checkid'];
                $doc->headerdata["passfisc"] = 0;
                $doc->save();
                $this->setSuccess("Виконано");
            } else {
               throw new \Exception($ret);
 
            }


        }
        if($this->_tvars['vkassa'] == true) {
            $vk = new  \App\Modules\VK\VK($this->_pos->vktoken) ;
            $ret = $vk->Check($doc) ;

            if(is_array($ret)) {
                $doc->headerdata["fiscalnumber"] = $ret['fiscnumber'];
                $doc->headerdata["tax_url"] = $ret['tax_url'];
                $doc->headerdata["vkassa"] = $ret['checkid'];
                  
                $doc->headerdata["passfisc"] = 0;
                $doc->save();
              
            } else {
                throw new \Exception($ret);
 
            }  
        }


        if ($this->_tvars['ppo'] == true) {


            $doc->headerdata["fiscalnumberpos"]  = $this->_pos->fiscalnumber;


            $ret = \App\Modules\PPO\PPOHelper::check($doc);
            if ($ret['success'] == false && $ret['doclocnumber'] > 0) {
                //повторяем для  нового номера
                $this->_pos->fiscdocnumber = $ret['doclocnumber'];
                $this->_pos->save();
                $ret = \App\Modules\PPO\PPOHelper::check($doc);
            }
            if ($ret['success'] == false) {
                  throw new \Exception($ret['data']);

            } else {
                //  $this->setSuccess("Выполнено") ;
                if ($ret['docnumber'] > 0) {
                    $this->_pos->fiscdocnumber = $ret['doclocnumber'] + 1;
                    $this->_pos->save();
                    $doc->headerdata["fiscalnumber"] = $ret['docnumber'];
                    $doc->headerdata["fiscalamount"] = $ret['fiscalamount'];
                    $doc->headerdata["fiscaltest"] = $ret['fiscaltest'];
                    $doc->headerdata["passfisc"] = 0;
                    $doc->save();
                    $this->setSuccess("Виконано");
                } else {

                     throw new \Exception("Не повернено фіскальний номер");

                }
            }

        }
            $conn->CommitTrans();
        } catch(\Throwable $ee) {
            global $logger;
            $conn->RollbackTrans();
            $this->setErrorTopPage($ee->getMessage());

            $logger->error($ee->getMessage() . " Документ " . $doc->meta_desc);
           
            
            return;
        } 
        $this->updateorderlist(null);
    }

    
   //постоплата
    public function onBorg($sender) {
        $id =  $sender->pbid->getText();
        $sum =  $sender->pbsum->getText();
        $onlystate =  $sender->onlystate->isChecked();
        $pay =  $sender->pbpay->getValue();
        $doc = Document::load($id);
     
        if($onlystate) {
           if( $doc->getHD('waitpay')==1) {
               $doc->setHD('waitpay',0) ;
               $doc->save(); 
           }
           if($doc->state==Document::STATE_WP) {
               $doc->updateStatus(Document::STATE_EXECUTED,true);
           }       
           $sender->clean();
           $this->updatechecklist(null); 
           return;
        }        
        
        if($pay==0) {
            $this->setError("Не вибрана  оплата");
            return;
        }
        
        $mf=0;
        if($pay==1) {
            $mf = $this->setupform->nal->getValue() ; 
        }
        if($pay==2) {
            $mf = $this->setupform->fbeznal->getValue() ; 
        }
 
         $am= H::fa($doc->payamount -   $doc->payed);
        if( $sum==0 ) {
            $this->setError("Не вказана  сума");
            return;
        }
        if($sum > $am ) {
            $this->setError("Сума більше боргу");
            return;
        }
      
        $conn = \ZDB\DB::getConnect();
        $conn->BeginTrans();
        try {

            \App\Entity\Pay::addPayment($id,time(),$sum,$mf) ;
            
            /*
            if($this->_tvars['checkbox'] == true) {

                $cb = new  \App\Modules\CB\CheckBox($this->pos->cbkey, $this->pos->cbpin) ;
                $ret = $cb->Payment($sum,$pay,$doc) ;

                if($ret=='') {
                    if($sum == $am) {
                        $doc->updateStatus(Document::STATE_PAYED);
                    }
                    $this->setSuccess("Виконано");
                } else {

                    throw new \Exception($ret);

                }


            }
            if($this->_tvars['vkassa'] == true) {
                $vk = new  \App\Modules\VK\VK($this->pos->vktoken) ;
                $ret = $vk->Check($doc) ;

                if(is_array($ret)) {
                    
                  
                } else {
                    throw new \Exception($ret);


                }  
            }


            if ($this->_tvars['ppo'] == true) {


                $doc->headerdata["fiscalnumberpos"]  = $this->pos->fiscalnumber;


                $ret = \App\Modules\PPO\PPOHelper::check($doc);
                if ($ret['success'] == false && $ret['doclocnumber'] > 0) {
                    //повторяем для  нового номера
                    $this->pos->fiscdocnumber = $ret['doclocnumber'];
                    $this->pos->save();
                    $ret = \App\Modules\PPO\PPOHelper::check($doc);
                }
                if ($ret['success'] == false) {
                      throw new \Exception($ret['data']);

                } else {
                    //  $this->setSuccess("Выполнено") ;
                    if ($ret['docnumber'] > 0) {
                        $this->pos->fiscdocnumber = $ret['doclocnumber'] + 1;
                        $this->pos->save();
                        $doc->headerdata["fiscalnumber"] = $ret['docnumber'];
                        $doc->headerdata["passfisc"] = 0;
                        $doc->save();
                        $this->setSuccess("Виконано");
                    } else {
                        throw new \Exception("Не повернено фіскальний номер");

                    }
                }

            }
            */
        
            $conn->CommitTrans();
        } catch(\Throwable $ee) {
            global $logger;
            $conn->RollbackTrans();
            $this->setErrorTopPage($ee->getMessage());

            $logger->error($ee->getMessage() . " Документ " . $doc->meta_desc);
      
            
            return;
        }        
        $sender->pbpay->setValue(0) ;
        $this->updatechecklist(null);
    }
    
    //служебные  внесения  выдачи
   
    public function onSinout($sender) {
        $sum=0;
        $type=0;
        $paytype=0;
         if($sender->id=="paysin") {
           $sum =  $sender->sinsum->getText();
           $paytype =  $sender->siniostate->getValue();
           $type=1;
           $sender->sinsum->setText(0) ;  
    
        }
        if($sender->id=="paysout") {
           $sum =  $sender->soutsum->getText();
           $paytype =  $sender->soutiostate->getValue();
           $type=2;
           $sender->soutsum->setText(0) ;
        }
      
        $sum = doubleval(trim($sum)) ;
        
        if($sum==0) return;
        try {
           if($paytype>0) {
           $doc=null;
           if( $type==1) {
               $doc= \App\Entity\Doc\Document::create('IncomeMoney') ;
               $doc->setHD('type',   $paytype );
               $doc->setHD('detail', 0);
               $doc->notes='Службове внесення';

           }
           if( $type==2) {
               $doc= \App\Entity\Doc\Document::create('OutcomeMoney') ;
               $doc->setHD('type',  $paytype);
               $doc->setHD('detail', 0);
               $doc->notes='Службова  видача';

           }
           
            
             $doc->document_number = $doc->nextNumber() ;
             $doc->amount = $sum ;
             $doc->payamount = $sum ;
             $doc->payed = 0 ;
             $doc->document_date = time(); ;
             $doc->setHD('payment' ,  $this->setupform->nal->getValue() );
             $doc->setHD('paymentname' ,  $this->setupform->nal->getValueName() );
             $doc->save();
             $doc->updateStatus(Document::STATE_NEW);
             $doc->updateStatus(Document::STATE_EXECUTED);         
          }  
    
        
            if($this->_tvars['checkbox'] == true) {

                $cb = new  \App\Modules\CB\CheckBox($this->_pos->cbkey, $this->_pos->cbpin) ;
                $ret = $cb->sinout($sum,$type ) ;

                if (strlen($ret['fiscnumber']??'') > 0) {
                 
                  //  $doc->headerdata["fiscalnumber"] = $ret['fiscnumber'];
                  //  $doc->save();    
           
                } else {

                    throw new \Exception($ret);

                }

            }
            
           if($this->_tvars['vkassa'] == true) {
               $vk = new  \App\Modules\VK\VK($this->_pos->vktoken) ;
               $ret = $vk->sinout($sum,$type ) ;

               
                if (strlen($ret['fiscnumber']??'') > 0) {
              
                      
   
                } else {

                    throw new \Exception($ret);

                }

            }
            if ($this->_tvars['ppo'] == true) {

               

                $ret = \App\Modules\PPO\PPOHelper::sinout($sum,$type,$this->_pos->pos_id);
                if ($ret['success'] == false  ) {
                    //повторяем для  нового номера
                    $this->_pos->fiscdocnumber = $ret['doclocnumber'];
                    $this->_pos->save();
                    $ret = \App\Modules\PPO\PPOHelper::sinout($sum,$type,$this->_pos->pos_id );
            
                }
                if (strlen($ret['docnumber']??'') > 0) {
                   
                      
                    $this->_pos->fiscdocnumber++;
                    $this->_pos->save();
  
                } else {
                    throw new \Exception("Не повернено фіскальний номер");
                }                
                if ($ret['success'] == false) {
                      throw new \Exception($ret['error']);

                }  

            }
            
               
            $this->setSuccess("Виконано");   
        } catch(\Throwable $ee) {
            global $logger;
          
            $this->setErrorTopPage($ee->getMessage());

            $logger->error($ee->getMessage() );
      
            
            return;
        }       
          
    }
       
    
    public function checkPromo($args, $post=null) {
        $code = trim($args[0]) ;
        if($code=='')  {
            return $this->jsonOK();  
        }
        $r = \App\Entity\PromoCode::check($code,$this->docpanel->listsform->customer->getKey())  ;
        if($r != ''){
            return $this->jsonError($r);                
        }
        $total = 0;

        foreach ($this->_itemlist as $item) {
            $total += H::fa($item->quantity * $item->price);
        }        

        $p = \App\Entity\PromoCode::findByCode($code);
        $disc = doubleval($p->disc );
        $discf = doubleval($p->discf );
        if($disc >0)  {
            $td = H::fa( $total * ($p->disc/100) );
            $ret=array('disc'=>$td) ;
            return $this->jsonOK($ret);
        }        
        
        if($discf >0)  {
          
            if($total < $discf)  {
               $discf =  $total;
            }
            $ret=array('disc'=>$discf) ;
            return $this->jsonOK($ret);
             
        }        
        
        return $this->jsonOK();            
       

    }   

    public function onOptions($sender){
         $this->optionsform->setVisible(true) ;
         $this->setupform->setVisible(false);
     }
 
    public function OnCancelOpt($sender){
         $this->optionsform->setVisible(false) ;
         $this->varpan->setVisible(false) ;
         $this->setupform->setVisible(true);
     }
    
    public function saveOptions($sender){
         
         
        $food = System::getOptions("food");
        if (!is_array($food)) {
            $food = array();
        }

        $food['worktype'] = $sender->foodworktype->getValue();
        $food['pricetype'] = $sender->foodpricetype->getValue();
        $food['pricetypeout'] = $sender->foodpricetypeout->getValue();
        $food['delivery'] = $sender->fooddelivery->isChecked() ? 1 : 0;
        $food['tables'] = $sender->foodtables->isChecked() ? 1 : 0;
        $food['diffbp'] = $sender->diffbp->isChecked() ? 1 : 0;
        $food['bell'] = $sender->foodbell->isChecked() ? 1 : 0;

        $food['pack'] = $sender->foodpack->isChecked() ? 1 : 0;

        $food['name'] = $sender->goodname->getText() ;
        $food['address'] = $sender->goodaddress->getText() ;
        $food['phone'] = $sender->goodphone->getText() ;
        $food['timepn'] = $sender->timepn->getText() ;
        $food['timesa'] = $sender->timesa->getText() ;
        $food['timesu'] = $sender->timesu->getText() ;
        $food['foodbasemenu'] = $sender->foodbasemenu->getValue() ;
        $food['foodbasemenuname'] = $sender->foodbasemenu->getValueName() ;
        $food['foodmenu2'] = $sender->foodmenu2->getValue() ;
        $food['foodmenu3'] = $sender->foodmenu3->getValue() ;
        $food['foodmenu4'] = $sender->foodmenu4->getValue() ;
        $food['foodmenuname'] = $sender->foodmenu2->getValueName() ;
        $food['foodmenuname3'] = $sender->foodmenu3->getValueName() ;
        $food['foodmenuname4'] = $sender->foodmenu4->getValueName() ;

        System::setOptions("food", $food);
        $this->setSuccess('Збережено');       
         
         
        \App\Application::Redirect("\\App\\Pages\\Service\\ARMFood");; 
     }
    
    public function onVariations($sender){
         $this->varpan->setVisible(true) ;
         $this->setupform->setVisible(false);  
         $this->varpandet->setVisible(false);  
         
         
         $this->updateVB();    
    }
    public function updateVB( ){
       
       $this->_vblist =  Item::find( "disabled<>1   and detail   like '%<isbasevarfood>1</isbasevarfood>%'  ",'itemname'  ) ;
     
       $itlist =  Item::findArray('itemname',"disabled<>1  and  item_type in (1,4,5 )  and detail  not  like '%<isbasevarfood>1</isbasevarfood>%'  and detail  not  like '%<isvarfood>1</isvarfood>%'  and cat_id in (select cat_id from item_cat where detail  not  like '%<nofastfood>1</nofastfood>%') ",'itemname'  ) ;     
       $this->varpan->varbaseform->varbaseitem->setOptionList($itlist);
       $this->varpan->varbaseform->varbaseitem->setValue(0);

       $this->varpan->varbaselist->Reload();
       
              
    }
    public function addVBItem($sender){
         $it= Item::load($sender->varbaseitem->getValue());
         if($it==null) return;
         $it->isbasevarfood=1;
         $it->foodvars=[];
         $it->save();
         $this->_vblist[$it->item_id] = $it;
         
         $this->updateVB();    
    }
    public function onVBRow($row) {
        $item = $row->getDataItem();

        $row->add(new Label('vbname', $item->itemname));
        $row->add(new Label('vbcode', $item->item_code));
        $row->add(new ClickLink('varlistedit', $this,'onVarEdit'));
        $row->add(new ClickLink('vbdel', $this,'onVarDel'))->setVisible(count($item->foodvars ??[]) ==0);

    }
    public function onVarDel($sender){
         $it = Item::load($sender->getOwner()->getDataItem()->item_id);
          
                 
         $it->isbasevarfood=0;
         $it->foodvars=[];
         $it->save();

         $tmp=[];
         foreach($this->_vblist as $k=>$v){
            if($k==$it->item_id) continue;
            $tmp[$k]=$v; 
         }
         $this->_vblist = $tmp;
         $this->updateVB();    
    }
    public function onVarEdit($sender){
        $this->varpan->setVisible(false) ;
        $this->varpandet->setVisible(true);
        $this->_vbitem = Item::load($sender->getOwner()->getDataItem()->item_id);
        $this->varpandet->vbbasename->setText($this->_vbitem->itemname);       
        
        $ids="0";
 
        foreach(   $this->_vbitem->foodvars   as $id){
          $ids =  $ids . "," . $id;  
        }
        $this->_vbdetlist = Item::find("disabled<> 1 and item_id in ({$ids})","itemname");
        
        $this->updateVBDet(); 
        
    }
    public function OnBackVbDet($sender){
       $this->varpan->setVisible(true) ;
       $this->varpandet->setVisible(false);  
       
        
       $this->updateVB();    
    }
    public function addVBItemDet($sender){
         $it= Item::load($sender->vardetitem->getValue());
         if($it==null) return;
         $it->isvarfood=1;
         
         $it->save();
         $this->_vbdetlist[$it->item_id] = $it;
        
         $this->_vbitem->foodvars = array_keys($this->_vbdetlist) ;
         $this->_vbitem->save();
         
         $this->updateVBDet();
         
              
    }
    public function onVBDetRow($row) {
        $item = $row->getDataItem();

        $row->add(new Label('vbdetname', $item->itemname));
        $row->add(new Label('vbdetcode', $item->item_code));
        $row->add(new Label('vbdetprice', H::fa($item->getPrice())  ));
 
        $row->add(new ClickLink('vbdetdel', $this,'onVarDetDel'));

    }
    public function onVarDetDel($sender){
         $it = Item::load($sender->getOwner()->getDataItem()->item_id);
         $it->isvarfood=0;
        
         $it->save();

         $tmp=[];
         foreach($this->_vbdetlist as $k=>$v){
            if($k==$it->item_id) continue;
            $tmp[$k]=$v; 
         }
         $this->_vbdetlist = $tmp;
         $this->_vbitem->foodvars = array_keys($this->_vbdetlist) ;
         $this->_vbitem->save();
        
         $this->updateVBDet();
            
    }
    public function updateVBDet( ){
       
       $itlist =  Item::findArray('itemname',"disabled<>1  and  item_type in (1,4,5 )  and detail  not  like '%<isbasevarfood>1</isbasevarfood>%'  and detail  not  like '%<isvarfood>1</isvarfood>%'  and cat_id in (select cat_id from item_cat where detail  not  like '%<nofastfood>1</nofastfood>%') ",'itemname'  ) ;     
   
       $this->varpandet->vardetform->vardetitem->setOptionList($itlist);
       $this->varpandet->vardetform->vardetitem->setValue(0);

       $this->varpandet->vardetlist->Reload();
       
              
    }
    
    public function OnAutoItemTr($sender) {
        $text = trim($sender->getText());
        $like = Item::qstr('%' . $text . '%');
        if ($sender->id == 'tritemfrom') {
            $store_id = $this->setupform->store->getValue();
            return \App\Entity\Stock::findArrayAC($store_id, $text);
        } else {
            return Item::findArray('itemname',"disabled<>1  and    (itemname like {$like} or item_code like {$like} )   "  );        
        }        
    }
  public function onTr($sender) {
     
       
       $from=intval($this->trform->tritemfrom->getKey());
       $to=intval($this->trform->tritemto->getKey());
       $qty=doubleval($this->trform->tritemqty->getText());
     
       if($from==0 || $to==0 || $qty==0 )
       {  
           $this->addAjaxResponse("  toastr.error('Не введено дані','',{timeOut:8000})        ", true  ) ;
           return; 
       }
     
       $conn = \ZDB\DB::getConnect();
       $conn->BeginTrans();
       
       try{
           $store_id = $this->setupform->store->getValue();
           //документ  Перекомплектация
           $doc = Document::create('TransItem');
           $doc->document_number = $doc->nextNumber();
           $doc->document_date =  time();
         
           $stfrom = \App\Entity\Stock::load($from) ;   
           $stfrom->qty = 1;

           $itto = Item::load($to) ;
           $itto->qty = $qty;
           $itto->price = $stfrom->partion;
           $doc->packDetails('detaildata', [$stfrom]);
           $doc->packDetails('detaildata2', [$itto]);
           $doc->headerdata['store'] = $store_id;
           $doc->headerdata['tostore'] = $store_id;
           $doc->amount = $stfrom->partion;
           $doc->notes = "АРМ кафе";
           
           $doc->save();
           $doc->updateStatus(Document::STATE_NEW);
           $doc->updateStatus(Document::STATE_EXECUTED);
           $conn->CommitTrans();
           $this->trform->clean();
       
           $this->addAjaxResponse(" closeModal('modaltran' )    ; toastr.success('Створено  документ {$doc->document_number}','',{timeOut:2000})        ", true  ) ;
           
       }
       catch(\Exception $e)  {
           $conn->RollbackTrans();
           
           $msg = str_replace("'", "`", $e->getMessage()) ;
     
           $this->addAjaxResponse("  toastr.error('". $msg ."','',{timeOut:8000})        ", true  ) ;
           return; 
       
       }
     }
  
    
    public  function afterRequest() {
        parent::afterRequest() ;
     
        $isajax=  \App\Application::$app->getRequest()->isAjaxRequest() ;
        if($isajax) return;
     
        if($this->docpanel->listsform->isVisible()) {
           
            $this->docpanel->listsform->btosave->setVisible($this->_doc->state < 4 || $this->_doc->state== 16); 
            $this->docpanel->listsform->passprod->setVisible($this->_doc->state < 4 || $this->_doc->state== 16); 
          
        }
        
    }
}
