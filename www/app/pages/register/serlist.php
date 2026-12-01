<?php

namespace App\Pages\Register;

use App\Application as App;
use App\Entity\Doc\Document;
use App\Entity\Service;
use App\Entity\Item;
use App\Helper as H;
use App\System;
use Zippy\Html\DataList\DataView;
use Zippy\Html\DataList\Paginator;
use Zippy\Html\DataList\ArrayDataSource;
use Zippy\Html\Form\Date;
use Zippy\Html\Form\Button;
use Zippy\Html\Form\DropDownChoice;
use Zippy\Html\Form\Form;
use Zippy\Html\Form\SubmitButton;
use Zippy\Html\Form\TextInput;
use Zippy\Html\Form\TextArea;
use Zippy\Html\Form\AutocompleteTextInput;
use Zippy\Html\Label;
use Zippy\Html\Link\ClickLink;
use Zippy\Html\Panel;

/**
 * журнал  услуг
 */
class SerList extends \App\Pages\Base
{
    private $_doc = null;
    public $_serlist = [];
    public $_itemlist = [];
    public $_fllist = [];
    public $_stlist = [];
    public $_cflist = [];

    /**
     *

     * @return DocList
     */
    public function __construct() {
        parent::__construct();
        if (false == \App\ACL::checkShowReg('SerList')) {
            \App\Application::RedirectHome() ;
        }

        $this->add(new Panel('listpan'));
        $this->listpan->add(new Form('filter'))->onSubmit($this, 'filterOnSubmit');

        $this->listpan->filter->add(new TextInput('searchnumber'));
        $this->listpan->filter->add(new TextInput('searchtext'));
        $this->listpan->filter->add(new DropDownChoice('status', array(0 => "Відкриті", 1 => "Нові", 2 => "Виконуються", 3 => "Всі"), 0));

        $doclist = $this->listpan->add(new DataView('doclist', new SerListDataSource($this), $this, 'doclistOnRow'));

        $this->listpan->add(new Paginator('pag', $doclist));
        $doclist->setPageSize(H::getPG());

        $this->add(new Panel("statuspan"))->setVisible(false);
     
        $this->statuspan->add(new Form('statusform'));

        $this->statuspan->statusform->add(new SubmitButton('bpos'))->onClick($this, 'statusOnSubmit');
        $this->statuspan->statusform->add(new SubmitButton('binvoice'))->onClick($this, 'statusOnSubmit');
        $this->statuspan->statusform->add(new SubmitButton('bwarranty'))->onClick($this, 'statusOnSubmit');
        $this->statuspan->statusform->add(new SubmitButton('bfin'))->onClick($this, 'statusOnSubmit');
        $this->statuspan->statusform->add(new SubmitButton('bshift')) ;
        $this->statuspan->statusform->add(new Button('btopay')) ;
    
        $this->statuspan->statusform->add(new SubmitButton('binproc'))->onClick($this, 'statusOnSubmit');
        $this->statuspan->statusform->add(new SubmitButton('bref'))->onClick($this, 'statusOnSubmit');
        $this->statuspan->statusform->add(new SubmitButton('bcancel'))->onClick($this, 'statusOnSubmit');
        $this->statuspan->statusform->add(new SubmitButton('btask'))->onClick($this, 'statusOnSubmit');
       


        $this->statuspan->add(new \App\Widgets\DocView('docview'));

        $this->listpan->doclist->Reload();
        $this->listpan->add(new ClickLink('csv', $this, 'oncsv'));
        $this->listpan->add(new ClickLink('options', $this, 'onoptions'));

        $this->add(new Panel("editpan"))->setVisible(false);
        $this->editpan->add(new Label('etotal'));

        $this->editpan->add(new Form('sform'));
        $this->editpan->sform->add(new DropDownChoice('sser', \App\Entity\Service::getList(), 0))->onChange($this, 'onChangeSer');
        $this->editpan->sform->add(new TextInput('sdesc'));
        $this->editpan->sform->add(new TextInput('sqty'));
        $this->editpan->sform->add(new TextInput('sprice'));
        $this->editpan->sform->add(new SubmitButton('ssubmit'))->onClick($this, 'saveSer');

      
        $this->editpan->add(new Form('iform'));
        $this->editpan->iform->add(new AutocompleteTextInput('iitem'))->onText($this, 'OnAutoItem');
        $this->editpan->iform->iitem->onChange($this, 'OnChangeItem', true);
        $this->editpan->iform->add(new TextInput('iqty'));
        $this->editpan->iform->add(new TextInput('iprice'));
        $this->editpan->iform->add(new TextInput('isn'));
        $this->editpan->iform->add(new SubmitButton('isubmit'))->onClick($this, 'saveItem');


        $this->editpan->add(new DataView('slist', new ArrayDataSource($this, "_serlist"), $this, 'slistOnRow'));
        $this->editpan->add(new DataView('ilist', new ArrayDataSource($this, "_itemlist"), $this, 'ilistOnRow'));
        $this->editpan->add(new Form('cfform'));
    
        $cstate=[];
        $sercustom =System::getOptions('sercustom') ;
        if(is_array($sercustom) && count($sercustom)==2) {
           $this->_cflist = $sercustom['fllist'];
           foreach( $sercustom['stlist'] as $s) {
              $cstate[$s->code] = $s->name ;
           }
        }    
        $this->editpan->cfform->add(new DropDownChoice('cstate', [], 0)) ;
        $this->editpan->cfform->add(new DataView('cfieldlist', new ArrayDataSource($this, "_cflist"), $this, 'cftlistOnRow')) ;
                                               
    
        $this->editpan->cfform->add(new ClickLink('closeedit', $this, 'onCloseEdit'));
        $this->editpan->cfform->add(new SubmitButton('saveedit' ))->onClick($this, 'onSaveEdit');
     
        
        $this->add(new Form("shiftform"))->onSubmit($this,'shiftOnSubmit');
        $this->shiftform->add(new TextArea('shiftmsg'));

   
        $this->add(new Form("paydolg"))->onSubmit($this,'pbOnSubmit');
        $this->paydolg->add(new TextInput('pbnumber'));
        $this->paydolg->add(new TextInput('pbsum'));
        $this->paydolg->add(new DropDownChoice('pbpay', \App\Entity\MoneyFund::getList() ));
        
        $this->add(new Panel("optiontpan"))->setVisible(false);
        $this->optiontpan->add(new ClickLink('optsave'))->onClick($this, 'saveoptions');
        $this->optiontpan->add(new ClickLink('optcancel'))->onClick($this, 'canceloptions');
        $form=$this->optiontpan->add(new Form("cfieldform")) ;
        $form->add(new TextInput('fcode')) ;
        $form->add(new TextInput('fname')) ;
        $form->add(new SubmitButton('fadd'))->onClick($this, 'faddOnClick') ;
        $this->optiontpan->add(new DataView('fllist', new ArrayDataSource($this, "_fllist"), $this, 'fllistOnRow'));
         
        
        $form=$this->optiontpan->add(new Form("cstatusform")) ;
        $form->add(new TextInput('scode')) ;
        $form->add(new TextInput('sname')) ;
        $form->add(new SubmitButton('sadd'))->onClick($this, 'saddOnClick') ;
        $this->optiontpan->add(new DataView('stlist', new ArrayDataSource($this, "_stlist"), $this, 'stlistOnRow'));
     
      
    }

    public function filterOnSubmit($sender) {
        $this->statuspan->setVisible(false);
        $this->listpan->doclist->Reload();
    }

    public function doclistOnRow(\Zippy\Html\DataList\DataRow $row) {
        $doc = $row->getDataItem();

        $row->add(new ClickLink('number', $this, 'showOnClick'))->setValue($doc->document_number);

        $row->add(new Label('date', H::fd($doc->document_date)));
        $row->add(new Label('onotes', $doc->notes));
        $row->add(new Label('amount', H::fa($doc->getAmountReg() )));

        $row->add(new Label('customer', $doc->customer_name));
        $row->add(new Label('customerphone', $doc->headerdata['customerphone'] ?? ''));

        $stname = Document::getStateName($doc->state);

        $row->add(new Label('state', $stname));
        $row->state->setText('<span class="badge  text-bg-secondary">' . $stname . '</span>', true);
        if ($doc->state == Document::STATE_NEW) {
            $row->state->setText('<span class="badge  text-bg-info">' . $stname . '</span>', true);
        }
        if ($doc->state == Document::STATE_READYTOSHIP || $doc->state == Document::STATE_INSHIPMENT || $doc->state == Document::STATE_DELIVERED) {
            $row->state->setText('<span class="badge  text-bg-success">' . $stname . '</span>', true);
        }
        if ($doc->state == Document::STATE_INPROCESS) {
            $row->state->setText('<span class="badge  text-bg-primary">' . $stname . '</span>', true);
        }

        if ($doc->state == Document::STATE_CLOSED || $doc->state == Document::STATE_EXECUTED) {
            $row->state->setText('<span class="badge  text-bg-secondary">' . $stname . '</span>', true);
        }
        if ($doc->state == Document::STATE_FAIL) {
            $row->state->setText('<span class="badge  text-bg-danger">' . $stname . '</span>', true);
        }
        if ($doc->state == Document::STATE_SHIFTED) {
            $row->state->setText('<span class="badge  text-bg-warning">' . $stname . '</span>', true);
        }
        $row->add(new ClickLink('show'))->onClick($this, 'showOnClick');
        $row->add(new ClickLink('edit'))->onClick($this, 'editOnClick');
        if ($doc->state < Document::STATE_EXECUTED || ($doc->state == Document::STATE_INPROCESS && floatval($doc->payed) ==0)) {
            $row->edit->setVisible(true);
        } else {
            $row->edit->setVisible(false);
        }
      
         
        $row->add(new Label('ispay'))->setVisible($doc->getHD('waitpay')==1 && $doc->state>3  );
        
   
        $row->setAttribute('data-did', $doc->document_id);
             
    }

    public function statusOnSubmit($sender) {
        if (\App\ACL::checkChangeStateDoc($this->_doc, true, true) == false) {
            return;
        }

        $state = $this->_doc->state;
     

        $gi = count($this->_doc->getChildren('GoodsIssue')) > 0;
        $task = count($this->_doc->getChildren('Task')) > 0;
         
        if ($sender->id == "btask") {
            if ($task) {

                $this->setWarn('Вже існує документ Наряд');
            }
            App::Redirect("\\App\\Pages\\Doc\\Task", 0, $this->_doc->document_id);
            return;
        }
        if ($sender->id == "bpos") {
            if (count($this->_doc->getChildren('POSCheck')) > 0) {
                $this->setWarn('Вже існує документ Чек');
            }
            App::Redirect("\\App\\Pages\\Service\\ARMPos", 0, $this->_doc->document_id);
            return;

        }
        if ($sender->id == "binvoice") {
            if (count($this->_doc->getChildren('Invoice')) > 0) {
                $this->setWarn('Вже існує документ Рахунок');
            }
            App::Redirect("\\App\\Pages\\Doc\\Invoice", 0, $this->_doc->document_id);
            return;

        }
        if ($sender->id == "bwarranty") {
 
            App::Redirect("\\App\\Pages\\Doc\\Warranty", 0, $this->_doc->document_id);
            return;            
        }
        if ($sender->id == "bref") {
            if ($gi || $task) {

                $this->setWarn('Були створені документи Наряд та/або Видаткова накладна');
            }
            $this->_doc->setHD('waitpay',0); 
            $this->_doc->save();  
            
            $this->_doc->updateStatus(Document::STATE_CANCELED);
            $this->_doc->updateStatus(Document::STATE_REFUSED);
        }
        if ($sender->id == "bcancel") {
            if ($gi || $task) {

                $this->setWarn('Були створені документи Наряд та/або Видаткова накладна');
            }
            $this->_doc->setHD('waitpay',0); 
            $this->_doc->save();  
            $this->_doc->updateStatus(Document::STATE_CANCELED);
        }

        if ($sender->id == "binproc") {
            $this->_doc->updateStatus(Document::STATE_INPROCESS);
        }
        if ($sender->id == "bfin") {
            $this->_doc->updateStatus(Document::STATE_FINISHED);

            if($this->_doc->payamount > 0 && $this->_doc->payamount > $this->_doc->payed) {
               
                  $this->_doc->updateStatus(Document::STATE_WP);
                
            }



        }



        $this->listpan->doclist->Reload(false);

        $this->updateStatusButtons();
    }

    public function updateStatusButtons() {


        $state = $this->_doc->state;

       
        $this->statuspan->statusform->bpos->setVisible(false);
        $this->statuspan->statusform->binvoice->setVisible(false);
        $this->statuspan->statusform->bshift->setVisible(false);
        $this->statuspan->statusform->bcancel->setVisible(false);
        $this->statuspan->statusform->bref->setVisible(false);
        $this->statuspan->statusform->btopay->setVisible(false);
   
        //новый
        if ($state < Document::STATE_EXECUTED) {
            $this->statuspan->statusform->binproc->setVisible(true);
            $this->statuspan->statusform->bwarranty->setVisible(true);

            $this->statuspan->statusform->bref->setVisible(false);
            $this->statuspan->statusform->btask->setVisible(false);
            $this->statuspan->statusform->bfin->setVisible(false);
        }


        // в работе
        if ($state == Document::STATE_INPROCESS) {

            $this->statuspan->statusform->binproc->setVisible(false);

            $this->statuspan->statusform->bwarranty->setVisible(true);
            $this->statuspan->statusform->bref->setVisible(true);
            $this->statuspan->statusform->btask->setVisible(true);
            $this->statuspan->statusform->bfin->setVisible(true);
            $this->statuspan->statusform->bshift->setVisible(true);
            $this->statuspan->statusform->bcancel->setVisible(true);
        }

        // выполнен
        if ($state == Document::STATE_FINISHED) {

            $this->statuspan->statusform->binproc->setVisible(false);

            $this->statuspan->statusform->bwarranty->setVisible(true);
            $this->statuspan->statusform->bref->setVisible(false);
            $this->statuspan->statusform->btask->setVisible(false);
            $this->statuspan->statusform->bfin->setVisible(false);
        }
        // ждет оплату
        if ($state == Document::STATE_WP) {

            $this->statuspan->statusform->binproc->setVisible(false);

            $this->statuspan->statusform->bwarranty->setVisible(false);
      //      $this->statuspan->statusform->bpos->setVisible(false);
            $this->statuspan->statusform->bref->setVisible(false);
            $this->statuspan->statusform->btask->setVisible(false);
            $this->statuspan->statusform->bfin->setVisible(false);
            
        }

        //к  оплате
        if ($state >3 && $this->_doc->getHD('paytype',0) < 3) {

            if($this->_doc->payamount > 0 &&  $this->_doc->payamount >  $this->_doc->payed) {
                $this->statuspan->statusform->btopay->setVisible(true);
           
            }

        }
   
      if ($state == Document::STATE_WP || $this->_doc->getHD('paytype',0) == 3) {

                $this->statuspan->statusform->bpos->setVisible(true);
                $this->statuspan->statusform->binvoice->setVisible(true);
                $this->statuspan->statusform->btopay->setVisible(false);
               

        }
        if ($state == Document::STATE_SHIFTED ) {

                $this->statuspan->statusform->binproc->setVisible(true);
                $this->statuspan->statusform->bref->setVisible(true);
                $this->statuspan->statusform->bcancel->setVisible(true);

                $this->statuspan->statusform->btask->setVisible(false);
                $this->statuspan->statusform->bfin->setVisible(false);
                $this->statuspan->statusform->btopay->setVisible(false);
                $this->statuspan->statusform->bwarranty->setVisible(false);
             

        }
        
    if ($state == Document::STATE_PAYED) {

            $this->statuspan->statusform->binproc->setVisible(false);

            $this->statuspan->statusform->bwarranty->setVisible(true);
            $this->statuspan->statusform->bref->setVisible(false);
            $this->statuspan->statusform->btask->setVisible(false);
            $this->statuspan->statusform->btopay->setVisible(false);
            $this->statuspan->statusform->bfin->setVisible(true);
        }
            
        
        //закрыт
        if ($state == Document::STATE_CLOSED) {
            $this->statuspan->statusform->binproc->setVisible(false);

            $this->statuspan->statusform->bwarranty->setVisible(false);
            $this->statuspan->statusform->bpos->setVisible(false);
            $this->statuspan->statusform->binvoice->setVisible(false);
            $this->statuspan->statusform->bref->setVisible(false);
            $this->statuspan->statusform->bcancel->setVisible(false);
            $this->statuspan->statusform->btask->setVisible(false);
            $this->statuspan->statusform->bfin->setVisible(false);
            $this->statuspan->statusform->setVisible(false);
        }
               
         $pt= $this->_doc->getHD('paytype');
        
        if ($pt ==1 ||  $pt==2) {
            $this->statuspan->statusform->bpos->setVisible(false);
        }        
        
    }

    //просмотр
    public function showOnClick($sender) {

        $this->_doc = $sender->owner->getDataItem();
        $this->_doc = $this->_doc->cast();
        if (false == \App\ACL::checkShowDoc($this->_doc, true)) {
            return;
        }

        $this->statuspan->setVisible(true);
        $this->statuspan->docview->setDoc($this->_doc);

        $this->addJavaScript(" $(\"[data-did={$this->_doc->document_id}]\").addClass( 'table-active') ",true)  ;

        $this->updateStatusButtons();
        
        $this->paydolg->pbpay->setValue($this->_doc->getMF()) ;
        $this->paydolg->pbnumber->setText($this->_doc->document_number) ;
        $this->paydolg->pbsum->setText( H::fa( $this->_doc->payamount - $this->_doc->payed )) ;
         
        
        $this->goAnkor('dankor');
    }

    public function editOnClick($sender) {
        $doc = $sender->getOwner()->getDataItem();
        if (false == \App\ACL::checkEditDoc($doc, true)) {
            return;
        }
        if($doc->state == Document::STATE_INPROCESS) {
            $this->listpan->setVisible(false);

            $this->editpan->setVisible(true);
            $this->_doc = $doc->cast();
            $this->_serlist =  $this->_doc->unpackDetails('detaildata') ;
            $this->_itemlist =  $this->_doc->unpackDetails('detail2data') ;

            $this->editpan->sform->sser->setValue(0) ;
            $this->editpan->sform->sdesc->setText('') ;
            $this->editpan->sform->sqty->setText('1') ;
            $this->editpan->sform->sprice->setText('') ;

            $this->editpan->iform->iitem->setKey(0) ;
            $this->editpan->iform->iitem->setText('') ;
            $this->editpan->iform->iqty->setText('1') ;
            $this->editpan->iform->iprice->setText('') ;

            $this->editpan->etotal->setText($doc->amount);
            $this->editpan->slist->Reload();
            $this->editpan->ilist->Reload();
          
            $cstate=[];
            $sercustom =System::getOptions('sercustom') ;
            if(is_array($sercustom) && count($sercustom)==2) {
               foreach( $sercustom['stlist'] as $s) {
                  $cstate[$s->code] = $s->name ;
               }
               $this->_cflist = $sercustom['fllist'];
            
        
                $cflistf = $this->_doc->unpackDetails('cflist');
                foreach($this->_cflist as $f ){
                   if(isset($cflistf[$f->code]) ){
                      $this->_cflist[$f->code]->val=$cflistf[$f->code]->val; 
                   }
                }        
            }    

              
            $this->editpan->cfform->cstate->setOptionList($cstate) ;            
            $this->editpan->cfform->cstate->setValue($doc->headerdata['cstate']??0);
                 
                $cflistf = $doc->unpackDetails('cflist');
            foreach($this->_cflist as $f ){
               if(isset($cflistf[$f->code]) ){
                  $this->_cflist[$f->code]->val=$cflistf[$f->code]->val; 
               }
            }            
            
            $this->editpan->cfform->cfieldlist->Reload();        
           
            return;
        }

        App::Redirect("\\App\\Pages\\Doc\\ServiceAct", $doc->document_id);
    }

    public function slistOnRow($row) {
        $ser = $row->getDataItem();
        $row->add(new Label('rsservice_name', $ser->service_name));
        $row->add(new Label('rsdesc', $ser->desc));
        $row->add(new Label('rsquantity', H::fqty($ser->quantity)));
        $row->add(new Label('rsprice', H::fa($ser->price)));
        $row->add(new Label('rsamount', H::fa($ser->price * $ser->quantity)));
        $row->add(new Label('rsdisc', floatval($ser->disc) != 0 ? "-".H::fa1($ser->disc) : ''));
        $row->add(new ClickLink('rsdel'))->onClick($this, 'sdelOnClick');

    }

    public function ilistOnRow($row) {
        $item = $row->getDataItem();
        $row->add(new Label('riname', $item->itemname));
        $row->add(new Label('ricode', $item->item_code . ( strlen($item->snumber) >0 ? ' с/н: '. $item->snumber :'')  ));
        $row->add(new Label('riquantity', H::fqty($item->quantity)));
        $row->add(new Label('riprice', H::fa($item->price)));
        $row->add(new Label('riamount', H::fa($item->price * $item->quantity)));
        $row->add(new Label('ridisc', floatval($item->disc) != 0 ? "-".H::fa1($item->disc) : ''));
        $row->add(new ClickLink('ridel'))->onClick($this, 'idelOnClick');

    }

    public function sdelOnClick($sender) {
        $ser = $sender->owner->getDataItem();
        $rowid =  array_search($ser, $this->_serlist, true);
        $this->_serlist = array_diff_key($this->_serlist, array($rowid => $this->_serlist[$rowid]));
        $this->ecalc()  ;
    }

    public function idelOnClick($sender) {
        $item = $sender->owner->getDataItem();
        $rowid =  array_search($item, $this->_itemlist, true);
        $this->_itemlist = array_diff_key($this->_itemlist, array($rowid => $this->_itemlist[$rowid]));
        $this->ecalc() ;

    }

    private function ecalc() {
        $this->editpan->ilist->Reload();
        $this->editpan->slist->Reload();
        $a = 0;
        foreach($this->_serlist as $s) {
            $a += ($s->price * $s->quantity);
        }
        foreach($this->_itemlist as $i) {
            $a += ($i->price * $i->quantity);
        }
        $this->editpan->etotal->setText(H::fa($a)) ;


    }
    public function cftlistOnRow($row) {
      $r = $row->getDataItem();
      $row->add(new Label('cfieldname', $r->name));
      $row->add(new TextArea('cfieldval' ))->setText(new \Zippy\Binding\PropertyBinding($r,'val') );
       
    }

    public function onSaveEdit($sender) {
        $this->_doc->packDetails('detaildata', $this->_serlist) ;
        $this->_doc->packDetails('detail2data', $this->_itemlist) ;

        $this->_doc->amount =  H::fa($this->editpan->etotal->getText());
        $this->_doc->payamount = floatval($this->_doc->amount)+ floatval($this->_doc->headerdata['bonus']??0) + floatval($this->_doc->headerdata['totaldisc']??0);

        $this->_doc->packDetails('cflist', $this->_cflist);
        $cst=    $this->editpan->cfform->cstate->getValue() ;
        if($cst !='0' && $cst !=  $this->_doc->getHD('cstate','0')  ) {
          
            $msg = new \App\Entity\Message();
            $msg->message = $this->editpan->cfform->cstate->getValueName();
            $msg->created = time();
            $msg->user_id = System::getUser()->user_id;
            $msg->item_id = $this->_doc->document_id;
            $msg->item_type = \App\Entity\Message::TYPE_DOC;

            $msg->save();             
        }
        $this->_doc->headerdata['cstate'] = $cst;
           
        $this->_doc->headerdata['timeentry'] = time();
        $this->_doc->save();
        $this->_doc->DoStore();
        $this->listpan->doclist->Reload();
        $this->listpan->setVisible(true);
        $this->editpan->setVisible(false);
    }

    public function onCloseEdit($sender) {
        $this->listpan->setVisible(true);
        $this->editpan->setVisible(false);

    }
    public function OnAutoItem($sender) {
        $store_id = $this->_doc->headerdata['store'];
        $text = trim($sender->getText());
        return Item::findArrayAC($text, $store_id);
    }

    public function onChangeSer($sender) {
        $id = $sender->getValue();
        $ser = Service::load($id) ;
        $price = $ser->getPrice($this->_doc->customer_id);
        $this->editpan->sform->sprice->setText($price) ;


    }
    public function OnChangeItem($sender) {
        $id = $sender->getKey();
        $item = Item::load($id);
        $store_id = $this->_doc->headerdata['store'];

        $customer_id = $this->_doc->customer_id  ;
        $price = $item->getPriceEx(array(
           'store'=>$store_id,
           'customer'=>$customer_id
        ));

        $this->editpan->iform->iprice->setText($price) ;

    }

    public function saveSer($sender) {
        $id = intval($this->editpan->sform->sser->getValue());
        $desc  =  $this->editpan->sform->sdesc->getText();
        $qty  = floatval($this->editpan->sform->sqty->getText());
        $price  = floatval($this->editpan->sform->sprice->getText());
        if($id ==0 || $qty==0 || $price==0) {
            $this->setError('Невірні дані')  ;
            return;
        }
        $ser = Service::load($id) ;
        $ser->quantity = $qty;
        $ser->desc = $desc;
        $ser->pureprice = $ser->getPurePrice();
        $ser->price = $price;
        if($ser->pureprice > $ser->price) {
            $ser->disc = number_format((1 - ($ser->price/($ser->pureprice)))*100, 1, '.', '') ;
        }

        $this->_serlist[]=$ser;
        $this->editpan->sform->sser->setValue(0) ;
        $this->editpan->sform->sdesc->setText('') ;
        $this->editpan->sform->sqty->setText('1') ;
        $this->editpan->sform->sprice->setText('') ;

        $this->ecalc()  ;

    }

    public function saveItem($sender) {
        $id = intval($this->editpan->iform->iitem->getKey());

        $snumber  = $this->editpan->iform->isn->getText();
        $qty  = floatval($this->editpan->iform->iqty->getText());
        $price  = floatval($this->editpan->iform->iprice->getText());
        if($id ==0 || $qty==0 || $price==0) {
            $this->setError('Невірні дані')  ;
            return;
        }
 
        $common = System::getOptions("common");
        
        $item = Item::load($id) ;
        $item->quantity = $qty;
        $item->snumber = $snumber;

        $item->pureprice = $item->getPurePrice();
        $item->price = $price;
        if($item->pureprice > $item->price) {
            $item->disc = number_format((1 - ($item->price/($item->pureprice)))*100, 1, '.', '') ;
        }
         
        if($common['usesnumber'] > 0 && $item->useserial == 1 ) {
            
            if (strlen($item->snumber) == 0  ) {

                $this->setError("Потрібен серійний номер");
                return;
            }
            
            $store_id = $this->_doc->headerdata['store'];

            $slist = $item->getSerials($store_id);
            
            if (in_array($snumber, $slist) == false) {

                $this->setError('Невірний серійний номер  ');
                return;
            }  
      
        }        
         
        
        $this->_itemlist[]=$item;
        $this->editpan->iform->iitem->setKey(0) ;
        $this->editpan->iform->iitem->setText('') ;
        $this->editpan->iform->isn->setText('') ;

        $this->editpan->iform->iqty->setText('1') ;
        $this->editpan->iform->iprice->setText('') ;

        $this->ecalc()  ;

    }


    public function oncsv($sender) {
        $list = $this->listpan->doclist->getDataSource()->getItems(-1, -1, 'document_id');

        $header = array();
        $data = array();

        $i = 0;
        foreach ($list as $d) {
            $i++;
            $data['A' . $i] = H::fd($d->document_date);
            $data['B' . $i] = $d->document_number;
            $data['C' . $i] = $d->customer_name;
            $data['D' . $i] = $d->amount;
            $data['E' . $i] = $d->notes;
        }

        H::exportExcel($data, $header, 'serlist.xlsx');
    }
    
    public function shiftOnSubmit($sender) {

            $text = trim($this->shiftform->shiftmsg->getText() );
                 
            if(strlen($text)==0) {
                return;
            }
        
            $conn = \ZDB\DB::getConnect();
            $conn->BeginTrans();

            try {
                $msg = new \App\Entity\Message();
                $msg->message = $text;
                $msg->created = time();
                $msg->user_id = System::getUser()->user_id;
                $msg->item_id =  $this->_doc->document_id;
                $msg->item_type = \App\Entity\Message::TYPE_DOC;

                $msg->save();    
                
                
                $this->_doc->updateStatus(Document::STATE_SHIFTED);
             
                $this->listpan->doclist->Reload();

                $this->shiftform->shiftmsg->setText('')  ;
                
                $conn->CommitTrans();

        } catch(\Exception $e) {
            $this->setError($e->getMessage()) ;
            $conn->RollbackTrans();
            return;
        }
       
    

    }

    public function pbOnSubmit($sender) {
        
        $sum = $sender->pbsum->getDouble() ;
        $mf = intval( $sender->pbpay->getValue() );
  
        $conn = \ZDB\DB::getConnect();
        $conn->BeginTrans();
        try {

            $this->_doc->payed =  \App\Entity\Pay::addPayment($this->_doc->document_id,time(),$sum,$mf) ;
     
          
            if( $this->_doc->state==Document::STATE_WP) {
               $this->_doc->updateStatus(Document::STATE_PAYED);
            }     
            if( $this->_doc->getHD('waitpay')==1) {
                $this->_doc->setHD('waitpay',0); 
                $this->_doc->save();
            }     
          
            $this->listpan->doclist->Reload();
            $this->statuspan->setVisible(false);
 
      
            $conn->CommitTrans();
            $sender->clean();
        } catch(\Throwable $ee) {
            global $logger;
            $conn->RollbackTrans();
            $this->setError($ee->getMessage());

    
            return;
        }       
        
    }
     

    public function onoptions($sender) {
        
       $this->listpan->setVisible(false);  
       $this->statuspan->setVisible(false);  
       $this->editpan->setVisible(false);  
       $this->optiontpan->setVisible(true);  
       
       $sercustom =System::getOptions('sercustom') ;
       if(is_array($sercustom) && count($sercustom)==2) {
           $this->_fllist = $sercustom['fllist'];
           $this->_stlist = $sercustom['stlist'];
       }
       $this->optiontpan->fllist->Reload();    
       $this->optiontpan->stlist->Reload();  
         
    } 
    
    public function faddOnClick($sender) {  
         $form=$this->optiontpan->cfieldform ;
         $code=$form->fcode->getText();
         $name=$form->fname->getText();
      
         $r= new \app\DataItem()  ;
         $r->code = $code;
         $r->name = $name;
         $r->val = "";
         $this->_fllist[$code]= $r;
         $this->optiontpan->fllist->Reload();          
         $form->clean();
    }
    public function fllistOnRow($row) {  
        $r = $row->getDataItem();
        $row->add(new Label('frcode', $r->code));
        $row->add(new Label('frname', $r->name));
        $row->add(new ClickLink('fdel'))->onClick($this, 'frdelOnClick');
        
    }
    public function frdelOnClick($sender) {  
        $r = $sender->owner->getDataItem();
        unset($this->_fllist[$r->code] );
        $this->optiontpan->fllist->Reload();      
    }
  
    public function saddOnClick($sender) {  
         $form=$this->optiontpan->cstatusform ;
         $code=$form->scode->getText();
         $name=$form->sname->getText();
      
         $r= new \app\DataItem()  ;
         $r->code = $code;
         $r->name = $name;
         $this->_stlist[$code]= $r;
         $this->optiontpan->stlist->Reload();          
         $form->clean();
        
    }
    public function stlistOnRow($row) {  
        $r = $row->getDataItem();
        $row->add(new Label('srcode', $r->code));
        $row->add(new Label('srname', $r->name));
        $row->add(new ClickLink('sdel'))->onClick($this, 'srdelOnClick');
       
    }
    public function srdelOnClick($sender) {  
        $r = $sender->owner->getDataItem();
        unset($this->_stlist[$r->code] );
        $this->optiontpan->stlist->Reload();      
       
    }
    
    public function saveoptions($sender) {

       System::setOptions('sercustom',['fllist'=>$this->_fllist ,'stlist'=>$this->_stlist ]) ;
 

       $this->listpan->setVisible(true);  
       $this->optiontpan->setVisible(false);  
        
    }        
  
    public function canceloptions($sender) {
       $this->listpan->setVisible(true);  
       $this->optiontpan->setVisible(false);  
    }        
     
}

/**
 *  Источник  данных  для   списка  документов
 */
class SerListDataSource implements \Zippy\Interfaces\DataSource
{
    private $page;

    public function __construct($page) {
        $this->page = $page;
    }

    private function getWhere() {
        $user = System::getUser();

        $conn = \ZDB\DB::getConnect();

        $where = "   meta_name  in( 'ServiceAct'  ) ";

        $status = $this->page->listpan->filter->status->getValue();
        if ($status == 0) {
            $where .= " and  state <>   " . Document::STATE_CLOSED;
        }
        if ($status == 1) {
            $where .= " and  state =  " . Document::STATE_NEW;
        }
        if ($status == 2) {
            $where .= " and state = " . Document::STATE_INPROCESS;
        }


        $st = trim($this->page->listpan->filter->searchtext->getText());
        if (strlen($st) > 2) {
            $st = $conn->qstr('%' . $st . '%');

            $where .= " and  (  notes like {$st} or    content like {$st}  )";
        }
        $sn = trim($this->page->listpan->filter->searchnumber->getText());
        if (strlen($sn) > 1) { // игнорируем другие поля
            $sn = $conn->qstr('%' . $sn . '%');
            $where = " meta_name  in( 'ServiceAct'  )  and document_number like  {$sn} ";
        }

        return $where;
    }

    public function getItemCount() {
        return Document::findCnt($this->getWhere());
    }

    public function getItems($start, $count, $sortfield = null, $asc = null) {
        $docs = Document::find($this->getWhere(), "  document_id desc", $count, $start);

        return $docs;
    }

    public function getItem($id) {

    }

}
