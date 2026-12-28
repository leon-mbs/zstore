<?php

namespace App\Pages;

use App\Application as App;
 
use App\Helper as H;
use App\Session;
use App\System;
use Zippy\Html\Label;
use Zippy\Html\Link\ClickLink;
use Zippy\Html\Form\Form;
use Zippy\Html\Form\SubmitButton  ;
use Zippy\Html\Form\TextInput;
use Zippy\Html\DataList\DataView;
use Zippy\Html\DataList\ArrayDataSource;
use Zippy\Binding\PropertyBinding as Bind;

class Base extends \Zippy\Html\WebPage
{
    public $user_id = 0;
    public $branch_id = 0;
    public $_pritems=[] ;
    protected $_printitems = [];
    

    public function __construct( ) {
        global $_config;


        \Zippy\Html\WebPage::__construct();
     
        Session::getSession()->setExportReport('');
  
        $user = System::getUser();
        if ($user->user_id == 0) {
            App::Redirect("\\App\\Pages\\Userlogin");
            return;
        }
        
        $this->user_id = $user->user_id ;
        
        //миграция  данных
        if(  Session::getSession()->migrationcheck != true && ($this instanceof \App\Pages\Update)==false) {
            H::migration() ;
            Session::getSession()->migrationcheck = true;
        }       
      //  $this->_tvars['curversion'] = System::CURR_VERSION ;

        $options = System::getOptions('common');

        //опции
        $this->_tvars["usescanner"] = $options['usescanner'] == 1  ;
        $this->_tvars["usescannermob"] = ($options['usescannermob']??0) == 1  ;
        $this->_tvars["usescale"] = $options['usescale'] == 1  ;

        $this->_tvars["useimages"] = $options['useimages'] == 1;
        $this->_tvars["usebranch"] = $options['usebranch'] == 1;
        $this->_tvars["usefood"] = $options['usefood'] == 1;
        $this->_tvars["useprod"] = $options['useprod'] == 1;
        $this->_tvars["usends"] = $options['usends'] == 1;
        $this->_tvars["useacc"] = $options['useacc'] == 1;
        $this->_tvars["useexcise"] = $options['useexcise'] == 1;
        $this->_tvars["useval"] = $options['useval'] == 1 && $options['usends'] != 1;

        $this->_tvars["usecattree"] = $options['usecattree'] == 1;
        $this->_tvars["storeemp"] = $options['storeemp'] == 1;
        $this->_tvars["usemobileprinter"] = $user->usemobileprinter == 1;
        $this->_tvars["canevent"] = $user->canevent == 1;
        if($user->rolename=='admins') {
            $this->_tvars["canevent"] = true;
        }
        $this->_tvars["noshowpartion"] = $user->noshowpartion;
        $this->_tvars["twodigit"] = round($options['amdigits']) > 0;

        $this->_tvars['qtydigits']  = intval($options['qtydigits'] ?? 0);
        $this->_tvars['amdigits']  = intval($options['amdigits'] ?? 0);

        
        $this->_tvars["usesnumber"] = $options['usesnumber']  > 0;
        $this->_tvars["usesnumberdate"] = $options['usesnumber']  == 2;
        $this->_tvars["usesnumberitem"] = $options['usesnumber']  == 3;
        

        $blist = array();
        if ($this->_tvars["usebranch"] == true) {
            $this->branch_id = System::getBranch();
            $blist = \App\Entity\Branch::getList(System::getUser()->user_id);
            if (count($blist) == 1) {
                $k = array_keys($blist); //если  одна
                $this->branch_id = array_pop($k);
                System::setBranch($this->branch_id);
            }

            //куки  после  логина
            if (System::getSession()->defbranch > 0 && $this->branch_id === null) {
                $this->branch_id = System::getSession()->defbranch;
                System::setBranch($this->branch_id);
            }
            if ($this->branch_id == null) {
                $this->branch_id = 0;
            }

        }
        //форма  филиалов
        $this->add(new \Zippy\Html\Form\Form('nbform'));
        $this->nbform->add(new \Zippy\Html\Form\DropDownChoice('nbbranch', $blist, $this->branch_id))->onChange($this, 'onnbFirm');

        $this->add(new ClickLink('logout', $this, 'LogoutClick'));
        $this->add(new Label('loginname', $user->username));

        $this->add(new Form('pr_itemsform' ));
        $this->pr_itemsform->add(new DataView('pr_items', new ArrayDataSource(new Bind($this, '_pritems')), $this, 'pr_itemsOnRow'));
        $this->pr_itemsform->add(new SubmitButton('btn_pr_items' ))->onClick($this,'saveLabelForm');
        $this->pr_itemsform->add(new SubmitButton('btn_del_items' ))->onClick($this,'delLabelForm');
      
        $this->add(new Label('pr_items_tag' ));
     

        //меню
        $menu = Session::getSession()->menu ?? [];
        if(count($menu)==0) {
            $menu["docmenu"] = H::generateMenu(1);
            $menu["repmenu"] = H::generateMenu(2);
            $menu["regmenu"] = H::generateMenu(3);
            $menu["refmenu"] = H::generateMenu(4);
            $menu["sermenu"] = H::generateMenu(5);
            Session::getSession()->menu = $menu;
        }

        $this->_tvars["docmenu"] = $menu["docmenu"];
        $this->_tvars["repmenu"] = $menu["repmenu"];
        $this->_tvars["regmenu"] = $menu["regmenu"];
        $this->_tvars["refmenu"] = $menu["refmenu"];
        $this->_tvars["sermenu"] = $menu["sermenu"];

        $this->_tvars["showdocmenu"] = count($this->_tvars["docmenu"]['groups']) > 0 || count($this->_tvars["docmenu"]['items']) > 0;
        $this->_tvars["showrepmenu"] = count($this->_tvars["repmenu"]['groups']) > 0 || count($this->_tvars["repmenu"]['items']) > 0;
        $this->_tvars["showregmenu"] = count($this->_tvars["regmenu"]['groups']) > 0 || count($this->_tvars["regmenu"]['items']) > 0;
        $this->_tvars["showrefmenu"] = count($this->_tvars["refmenu"]['groups']) > 0 || count($this->_tvars["refmenu"]['items']) > 0;
        $this->_tvars["showsermenu"] = count($this->_tvars["sermenu"]['groups']) > 0 || count($this->_tvars["sermenu"]['items']) > 0;


        $this->_tvars["islogined"] = $user->user_id > 0;
        $this->_tvars["isadmin"] = $user->userlogin == 'admin';
        $this->_tvars["isadmins"] = $user->rolename == 'admins';
        $this->_tvars["isemp"] = $user->employee_id>0 ;
        $this->_tvars["showtimesheet"] = ($user->rolename == 'admins' || $user->employee_id>0);

        if ($this->_tvars["usebranch"] == false) {
            $this->branch_id = 0;
            System::setBranch(0);
        }
        $this->_tvars["smart"] = H::generateSmartMenu();
        //модули
        $modules = System::getOptions('modules');

        $this->_tvars["shop"] = $modules['shop'] == 1;
        $this->_tvars["ocstore"] = $modules['ocstore'] == 1;
        $this->_tvars["woocomerce"] = $modules['woocomerce'] == 1;
        $this->_tvars["horoshop"] = $modules['horoshop'] == 1;
        $this->_tvars["note"] = $modules['note'] == 1;
        $this->_tvars["issue"] = $modules['issue'] == 1;

        $this->_tvars["ppo"] = $modules['ppo'] == 1;
        $this->_tvars["df"] = $modules['df'] == 1;
        $this->_tvars["np"] = $modules['np'] == 1;
        $this->_tvars["promua"] = $modules['promua'] == 1;
        $this->_tvars["checkbox"] = $modules['checkbox'] == 1;
        $this->_tvars["vkassa"] = $modules['vkassa'] == 1;
        $this->_tvars["vdoc"] = $modules['vdoc'] == 1;
        $this->_tvars["freg"] = $modules['freg'] == 1;
        $this->_tvars["rozetka"] = ($modules['rozetka'] ?? 0) == 1;



        //  $printer = System::getOptions('printer');

        $this->_tvars["psurl"] =  $user->pserver ;
        $this->_tvars["printserver"] = $user->prtype == 1;
        $this->_tvars["psurllabel"] =  $user->pserverlabel ;
        $this->_tvars["printserverlabel"] = $user->prtypelabel == 1;


        $this->_tvars["smsscript"] = false;
        $sms = System::getOptions('sms');
        if($sms['smstype']==4 && $sms['smscustlang']=='js') {
           $this->_tvars["smsscript"] =base64_decode( $sms['smscustscript']??'');
            
        }
        //доступы к  модулям
        if (strpos(System::getUser()->modules ?? '', 'shop') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["shop"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'note') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["note"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'issue') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["issue"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'ocstore') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["ocstore"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'woocomerce') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["woocomerce"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'horoshop') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["horoshop"] = false;
        }

        if (strpos(System::getUser()->modules ?? '', 'ppo') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["ppo"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'np') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["np"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'df') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["df"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'promua') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["promua"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'checkbox') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["checkbox"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'vkassa') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["vkassa"] = false;
        }
       
     
        if (strpos(System::getUser()->modules ?? '', 'vdoc') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["vdoc"] = false;
        }
        if (strpos(System::getUser()->modules ?? '', 'rozetka') === false && System::getUser()->rolename != 'admins') {
            $this->_tvars["rozetka"] = false;
        }
       

        $this->_tvars["fiscal"] = $this->_tvars["checkbox"] || $this->_tvars["ppo"] || $this->_tvars["vkassa"] ;
        //показываем раздел меню  если не пустой
        if ($this->_tvars["shop"] ||
            $this->_tvars["ocstore"] ||
            $this->_tvars["woocomerce"] ||
            $this->_tvars["horoshop"] ||
            $this->_tvars["note"] ||
            $this->_tvars["issue"] ||
            $this->_tvars["promua"] ||
            $this->_tvars["ppo"] ||
            $this->_tvars["checkbox"] ||
            $this->_tvars["vkassa"] ||
            $this->_tvars["vdoc"] ||
            $this->_tvars["df"] ||
            $this->_tvars["rozetka"] ||
            $this->_tvars["np"]
        ) {
            $this->_tvars["showmodmenu"] = true;
        } else {
            $this->_tvars["showmodmenu"] = false;
        }

        /*
        if ($this->_tvars["isadmins"]) {  //для  роли админов  видны  все  разделы  меню
            $this->_tvars["showdocmenu"] = true;
            $this->_tvars["showrepmenu"] = true;
            $this->_tvars["showregmenu"] = true;
            $this->_tvars["showrefmenu"] = true;
            $this->_tvars["showsermenu"] = true;
            $this->_tvars["showmodmenu"] = true;
        }   */
        
       
        //не показывать  боковое  меню
        $this->_tvars["showsidemenu"] = $user->hidemenu != 1 ;

     
        //сворачивать  боковое  меню
         $this->_tvars["collapsesidebar"] = $user->collapsesidebar == 1 ;
      

        $this->_tvars["darkmode"] = $user->darkmode == 1 ?"dark":"light";
        $this->_tvars["darkmodecss"] = $user->darkmode == 1 ?true:false;
     

    
      
        $this->_tvars["scalescript"] = $user->scalescript  ;

       

        //для скрытия блока разметки  в  шаблоне страниц
        $this->_tvars["hideblock"] = false;

     
    //    $duration =  Session::getSession()->duration() ;
     //   $this->_tvars['showver'] = $duration < 60   ;

        //планировщик
        $this->_tvars['cron']  = false;
        if(\App\System::useCron() ) {
              $last = \App\Session::getSession()->lastcron ?? 0  ;
              if(   (time() - $last) > \App\Entity\CronTask::MIN_INTERVAL) {
                  $this->_tvars['cron'] = true;
                  \App\Session::getSession()->lastcron = time();
              }         
        }
        
          
    
    }

    public function LogoutClick($sender) {
         H::logout();
    }

    
    // переключение  филиала
    public function onnbFirm($sender) {
        $branch_id = $sender->getValue();
        System::setBranch($branch_id);

        setcookie("branch_id", $branch_id, time() + 60 * 60 * 24 * 30);

        $page = get_class($this);
        App::Redirect($page);
    }

   // для  проверки  повторной  отправки 
   public function isExecuted() {
        if ($this->document_id == 0) {
            return false;
        }
        $conn = \ZDB\DB::getConnect();
        $state = intval($conn->GetOne("select state from documents where document_id=" . $this->document_id));

        return $state >= self::STATE_EXECUTED;
    }    
    
    //вывод ошибки,  используется   в дочерних страницах

    public function setError($msg,$log=false ) {

        if($log) {
            H::logerror($msg) ;
        }
        $msg = str_replace("'", "`", $msg) ;
        $msg = str_replace("\"", "`", $msg) ;
        $msg = str_replace("\n", " ", $msg) ;
        $msg = str_replace("\r", " ", $msg) ;
     
        if($msg != "" && $this->isAjaxRequest()   ) {
           $this->addAjaxResponse("toastr.error('" . $msg . "','',{timeOut:8000})        ", true);
           return;
        }       
        System::setErrorMsg($msg);
    }

    /**
    * @deprecated
    */
    public function setErrorTopPage($msg) {
        $msg = str_replace("'", "`", $msg) ;
        $msg = str_replace("\"", "`", $msg) ;
        $msg = str_replace("\n", " ", $msg) ;
        $msg = str_replace("\r", " ", $msg) ;
         
 
        System::setErrorMsg($msg  );
    }

    public function setSuccess($msg ) {
        $msg = str_replace("'", "`", $msg) ;
        $msg = str_replace("\"", "`", $msg) ;
        $msg = str_replace("\n", " ", $msg) ;
        $msg = str_replace("\r", " ", $msg) ;
 
        if($msg != "" && $this->isAjaxRequest()   ) {
           $this->addAjaxResponse("toastr.success('" . $msg . "','',{timeOut:2000})        ", true);
           return;
        }
        System::setSuccessMsg($msg);
    }

    public function setWarn($msg ) {
        $msg = str_replace("'", "`", $msg) ;
        $msg = str_replace("\"", "`", $msg) ;
        $msg = str_replace("\n", " ", $msg) ;
        $msg = str_replace("\r", " ", $msg) ;
         if($msg != "" && $this->isAjaxRequest()  ) {
           $this->addAjaxResponse("toastr.warning('" . $msg . "','',{timeOut:4000})        ", true);
           return;
        }
        System::setWarnMsg($msg);
    }

    public function setInfo($msg ) {
        $msg = str_replace("'", "`", $msg) ;
        $msg = str_replace("\"", "`", $msg) ;
        $msg = str_replace("\n", " ", $msg) ;
        $msg = str_replace("\r", " ", $msg) ;
        if($msg != "" && $this->isAjaxRequest()   ) {
           $this->addAjaxResponse("toastr.info('" . $msg . "','',{timeOut:3000})        ", true);
           return;
        }
        System::setInfoMsg($msg);
    }
 
 

    final protected function isError() {
        return (strlen(System::getErrorMsg()) > 0 || strlen(System::getErrorMsg()) > 0);
    }

    public function beforeRender() {
        parent::beforeRender()  ;
        $user = System::getUser();
        $this->_tvars['notcnt'] = \App\Entity\Notify::isNotify($user->user_id);
        $this->_tvars['taskcnt'] = \App\Entity\Event::isNotClosedTask($user->user_id);
            
             
    }

    
    /**
     * Після звичайного (не ajax) POST відповідаємо редиректом на GET цієї ж сторінки.
     * Інакше в історії браузера лишається POST і кнопка «Назад» упирається
     * в «Підтвердьте повторне надсилання форми».
     * JavaScript, доданий обробником (фіскальний чек, друк, звук), переносимо через сесію.
     */
    public function afterRequest() {
        parent::afterRequest();

        $request = App::$app->getRequest();
        if (($_SERVER['REQUEST_METHOD'] ?? '') != 'POST' || $request->isAjaxRequest() || $request->isBinaryRequest()) {
            return;
        }
        $response = App::$app->getResponse();
        if ($response->isRedirect()) {
            return;    //обробник сам кудись перенаправив
        }

        Session::getSession()->prgjs = array($response->JSrender, $response->JSrenderDocReady);
        $response->JSrender = '';
        $response->JSrenderDocReady = '';
        $response->toBaseUrl();
    }
    
    protected function afterRender() {

        
 //JavaScript, відкладений через редирект після POST (див. afterRequest)
        $prgjs = Session::getSession()->prgjs;
        if (is_array($prgjs)) {
            Session::getSession()->prgjs = null;
            $response = App::$app->getResponse();
            $response->JSrender .= $prgjs[0];
            $response->JSrenderDocReady .= $prgjs[1];
        }        
        
        
        $user = System::getUser();
        if (strlen(System::getErrorMsg() ?? '') > 0) {
           
            $this->addJavaScript("toastr.error('" . System::getErrorMsg() . "','',{timeOut:8000})        ", true);
        }
        if (strlen(System::getWarnMsg() ?? '') > 0) {
            $this->addJavaScript("toastr.warning('" . System::getWarnMsg() . "','',{timeOut:4000})        ", true);
        }
        if (strlen(System::getSuccesMsg() ?? '') > 0) {
            $this->addJavaScript("toastr.success('" . System::getSuccesMsg() . "','',{timeOut:2000})        ", true);
        }
        if (strlen(System::getInfoMsg() ?? '') > 0) {
            $this->addJavaScript("toastr.info('" . System::getInfoMsg() . "','',{timeOut:3000})        ", true);
        }
      
        
        $this->setError('');
        $this->setSuccess('');
        $this->setInfo('');
        $this->setWarn('');
        
        
        parent::afterRender()  ;
    }

    //Перезагрузить страницу  с  клиента
    //например для  сброса  адресной строки  после  команды удаления
    final protected function resetURL() {
        \App\Application::$app->setReloadPage();
    }

    public function goDocView() {
        $this->goAnkor('dankor');
    }

    public function sendMsg($args, $post) {

        $n = new \App\Entity\Notify();
        $n->user_id = $post["sendmsgrecid"];
        $n->message = $post["sendmsgtext"];
        $n->sender_id = System::getUser()->user_id;
        $n->save();

       return $this->jsonOK() ;
    }

    public function getCustomerInfo($args, $post) {
        $conn= \ZDB\DB::getConnect() ;

        $c = \App\Entity\Customer::load((int)$args[0]);
        if($c==null) {
            return $this->jsonOK("N/A");  
        }

         $header = [];

        $header['name'] = $c->customer_name;
        $header['phone'] = $c->phone;
        $header['edrpou'] = $c->edrpou;
        $header['email'] = strlen($c->email) > 0 ?  "<a target=\"_blank\" href=\"mailtp:{$c->email}\">{$c->email}</a>"  : false;
        $header['address'] = strlen($c->address) > 0 ? $c->address : false;
        $header['telega'] = strlen($c->telega) > 0 ? "<a target=\"_blank\" href=\"tg://resolve?domain={$c->telega}\">{$c->telega}</a>" : false;  
        
        $header['viber'] = strlen($c->viber) > 0 ? "<a target=\"_blank\" href=\"viber://chat?number={$c->viber}\">{$c->viber}</a>" : false;    
        $header['comment'] = strlen($c->comment) > 0 ? $c->comment : false;

        $header['bonus'] = intval($c->getBonus());
        if($header['bonus']==0) {
            $header['bonus'] = false;
        }
        $header['dolg'] = doubleval($c->getDolg());

        if($header['dolg']>0) {
            $header['dolg'] ='+'.$header['dolg'] ;
        }
        if($header['dolg']==0) {
            $header['dolg'] = false;
        }
        $header['disc'] = doubleval($c->getDiscount());
        if($header['disc']==0) {
            $header['disc'] = false;
        }
        $header['last'] = false;
        $doc = \App\Entity\Doc\Document::getFirst(" customer_id={$c->customer_id}", "document_id desc") ;
        if($doc != null) {
            $header['last']= $doc->meta_desc .' '. $doc->document_number;
            $header['lastdate']=H::fd($doc->document_date);
            $header['lastsum']=H::fa($doc->amount);
            $header['laststatus']   =  \App\Entity\Doc\Document::getStateName($doc->state)  ;

            $header['goods'] = [];

            $sql = "select items.item_id, items.itemname,items.item_code    from 
             entrylist_view  join items  on items.item_id = entrylist_view.item_id 
             where entrylist_view.customer_id={$c->customer_id}  
             order  by  entry_id desc  limit 0,10 "    ;

            foreach($conn->Execute($sql) as $i) {
                $header['goods'][$i['item_id']] = $i;
            }

            $header['goods']  =  array_values($header['goods']) ;

        }


        $header['smscode'] = false;

        $sms = System::getOptions("sms");
        if(intval($sms) > 0 && strlen($c->phone)>0) {
            $header['smscode'] = "".rand(100, 990)  ;
            $header['click'] = "onclick=\"sendSMSCust('{$c->phone}',{$header['smscode']})\"" ;

        }
        $header['sumall'] = H::fa($c->sumAll());


        $report = new \App\Report('cinfo.tpl');
        $data = $report->generate($header);
        $data = str_replace("'", "`", $data)  ;
        //  $data = str_replace("\"","`",$data)  ;

  
        return $this->jsonOK($data);

    }

    public function getItemInfo($args, $post) {
        $conn= \ZDB\DB::getConnect() ;

        $it = \App\Entity\Item::load((int)$args[0]);
        if($it==null) {
               return $this->jsonOK("N/A"); 
        }

        
        $header = [];

        $header['itemname'] = $it->itemname;
        $header['item_code'] = $it->item_code;
        $header['bar_code'] = $it->bar_code;
        $header['brand'] = $it->manufacturer;
        $header['cat_name'] = $it->cat_name;
        $header['qty'] =  H::fqty( $it->getQuantity() );
        $header['price'] = H::fa(  $it->getPrice() );
        $header['notes'] = str_replace("'","`",$it->notes) ;
        $header['image'] = false;
        if($it->image_id >0) {
            $url=$it->getImageUrl();
            $header['image'] = $url;
        }
    
        $report = new \App\Report('iteminfo.tpl');
        $data = $report->generate($header);
        $data = str_replace("'", "`", $data)  ;
        //  $data = str_replace("\"","`",$data)  ;
 
         return $this->jsonOK($data);

    }

    public function sendSMSCode($args, $post) {


        $ret =  \App\Comm::sendSMS($args[0], $args[1])  ;
        return $this->jsonOK($ret ?? "") ;

    }


    
    /**
    * добавляет строку  заказа в  заявку  поставщику
    * 
    * @param mixed $args   $args[0] - item_id;  $args[1]  - количество
    * @param mixed $post
    * @return mixed
    */
    public function addItemToCO($args, $post=null) {
        $args[0] =  (int) $args[0] ;
        try{
            $e = \App\Entity\Entry::getFirst("item_id={$args[0]} and quantity > 0 and document_id in (select document_id from documents_view where  meta_name='GoodsReceipt' ) ","entry_id desc")  ;
 
            $d = \App\Entity\Doc\Document::load($e->document_id ??0)  ;
            $customer_id = 0;
            $quantity = 0;
            $price = 0;
            if($d != null) {
                $price = $e->partion;
                $quantity = $e->quantity;
                $customer_id = $d->customer_id;
            }
            $p = \App\Entity\CustItem::getFirst("item_id={$args[0]}   ","custitem_id desc")  ;
            if($p != null) {
                $price = $p->price;
                $customer_id = $p->customer_id;
            }
            if($d != null && $p != null) {  //сравниваем дату закупки и прайса
               if($d->document_date > $p->updatedon )  {
                  $price = $e->partion; 
                  $customer_id = $d->customer_id;
               }
               if($d->document_date < $p->updatedon )  {
                  $price = $p->price; 
                  $customer_id = $p->customer_id;
               }
            }
           
           
            if($customer_id == 0) {
                return "По  даному  ТМЦ  не знайдено  закупок або  прайсу  постачальника  ";
            }
           
           
            if(($args[1] ??0)  > 0) {
                $quantity = $args[1] ;
            }
            //ищем незакрытую заявку
            $co = \App\Entity\Doc\Document::getFirst("meta_name='OrderCust' and  customer_id={$customer_id}   and state=1 ","document_id desc") ;
            
            if($co==null) {
                $co = \App\Entity\Doc\Document::create('OrderCust');
                $co->document_number = $co->nextNumber();        
                $co->customer_id = $customer_id;        
                $co->save();
                $co->updateStatus(1);
            }  else {
                $co->document_date = time(); 
                $co->save();
            }

            $items=  $co->unpackDetails('detaildata');
            $i=-1;
            foreach($items as $k=>$v)  {
                if($v->item_id == $args[0] ) {
                    $i=  $k;
                    break;
                }
            }
            if($i==-1)  {
                $item = \App\Entity\Item::load((int)$args[0]);
     
                $item->quantity = $quantity;
                $item->price = $price;
                $item->rowid = $item->item_id;        
                $items[$item->rowid]=$item;
            }   else {
                $items[$i]->quantity += $quantity;  
            }
            $total = 0;


            foreach ($items as $item) {
                $item->amount = H::fa($item->price * $item->quantity);

                $total = $total + $item->amount;
            }
            $co->amount= H::fa($total);
            
            
            $co->packDetails('detaildata',$items);
            $co->save();
            
            return "";
        } catch(\Exception $e){
            return $e->getMessage() ;
        }

    }

    /**
    * документ для отправки на  фискальный регистратор (через javascript)
    * 
    * @param mixed $args
    * @param mixed $post
    */
    public function loadDocFR($args, $post=null) {
        $doc = \App\Entity\Doc\Document::load((int)$args[0]);
        $doc = $doc->cast();
                   
        $ret=[];
        $ret['type']  = 'C';
        if($doc->meta_name=='ReturnIssue')   $ret['type']  = 'R';
 
        $ret['number']  = $doc->document_number;
        $ret['cashier']  = $doc->getCashier();
        $ret['totalamount']  = H::fa($doc->amount); //сумма  по документу
        $ret['payamount']  = H::fa($doc->payamount);  //к оплате
        $ret['bonus']  = 0;
        $ret['discount']  = 0;
        $ret['rest']  = 0;
        $ret['nal']  = 0;
        $ret['beznal']  = 0;
        $ret['prepaid']  = 0;
        $ret['credit']  = 0;
        $ret['slogan']  =  $doc->headerdata["checkslogan"]??'';  
        $ret['exciseval'] =   H::fa($doc->headerdata['exciseval']??0)  ;
    
        $payed  =    doubleval($doc->headerdata['payed']) + doubleval($doc->headerdata['payedcard']??0);
     
        $ret['payed']  = H::fa($payed);
        $delbonus = $doc->getBonus(false) ;
        if($delbonus >0) {
           $ret['bonus']  = H::fa($delbonus); //списано  бонусов
        }
        if($doc->headerdata["totaldisc"] >0) {
           $ret['discount']  = H::fa($doc->headerdata["totaldisc"]); //общая  скидка
        }
        if($doc->headerdata["exchange"] >0) {
           $ret['rest']  = H::fa($doc->headerdata["exchange"]??0); //сдача
        }
       
          
        
        if($ret['type']  == 'R') {
           $mf = \App\Entity\MoneyFund::load($doc->headerdata['payment']);
           if ($mf->beznal == 1) {
              $ret['beznal']  = H::fa($doc->payed);
           } else {
              $ret['nal']  = H::fa($doc->payed);
           }
    
        } else {
        
            if(($doc->headerdata['payment']??0)  >0) {
                $mf = \App\Entity\MoneyFund::load($doc->headerdata['payment']);
     
                if ($mf->beznal == 1) {
                    
                    $ret['beznal']  = H::fa($payed);
                    // в долг
                    if ($payed < $doc->payamount) {
                         $ret['credit']  = H::fa($doc->payamount -$payed);
                    }
                } else {
                    $ret['nal']  = H::fa($payed);
               
                    
                    //сдача
                    if ($doc->headerdata["exchange"] > 0) {
                        $ret['rest']  = H::fa($payed- $doc->headerdata["exchange"]);
                    }
                    // в долг
                    if ($payed < $doc->payamount) {
                        $ret['credit']  = H::fa($doc->payamount -$payed);
                    }

                     
                }
            } else {
                if($doc->headerdata['mfnal']  >0 && $doc->headerdata['payed'] > 0) {
     
                    $ret['nal']  = H::fa($doc->headerdata['payed']);
               
                    //сдача
                    if ($doc->headerdata["exchange"] > 0) {
                        $ret['rest']  = H::fa($payed- $doc->headerdata["exchange"]);
                    }
            
                }
                if($doc->headerdata['mfbeznal']  >0 && $doc->headerdata['payedcard'] > 0) {
           
                    $ret['beznal']  = H::fa($doc->headerdata['payedcard']);
               
                 
                }

            }

            // в долг
            if ($payed < $doc->payamount) {
                $ret['credit']  = H::fa($doc->payamount -$payed);
                
              
            }
            // предоплата
            if ($doc->headerdata['prepaid']>0) {
                $ret['prepaid']  = H::fa($doc->headerdata['prepaid']);
            }        
        }
        
        
        $ret['items']  = [];
        foreach ($doc->unpackDetails('detaildata') as $item) {
           $it= array(
                'id'  => $item->item_id,
                'article'  => $item->item_code,
                'name'  => $item->itemname,  
                'qty'   => H::fqty($item->quantity) ,
                'price'   => H::fa($item->price) 
               
            );
            if(strlen($item->shortname) >0)  $it['name'] =  $item->shortname;
            if(strlen($item->bar_code) >0)  $it['bar_code'] =  $item->bar_code;
            if(strlen($item->uktz) >0)  $it['uktz'] =  $item->uktz;
            if(strlen($item->aklist??'') >0)  $it['excisestamps'] =  explode(",",$item->aklist ) ;
      
            $ret['items'][] = $it;


        }   
        
    
        
        return $this->jsonOK($ret) ;
    }

    /**
    * запись фискального номера с  фискального регистратора
    * 
    * @param mixed $args
    * @param mixed $post
    */
    public function saveDocFR($args, $post=null) {
        $doc = \App\Entity\Doc\Document::load((int)$args[0]);
        if($doc != null){
            if(strlen($args[1] ??'')>0) {
               $doc->headerdata["passfisc"] = 0;
               $doc->headerdata["fiscalnumber"] = $args[1];
            } else {     //если  была ошибка
               $doc->headerdata["passfisc"] = 1;  
            }
            $doc->save() ;
        }
        return $this->jsonOK("") ;
    }

    public function printLabelForm($items) {
         $this->_pritems=[]  ;
         foreach($items as $item)  {
            if($item->noprint == 1) {
                continue;
            }     
            $this->_pritems[$item->item_id]= $item;
         }
         $this->pr_itemsform->pr_items->Reload();
        
         $this->addJavaScript(" openModal('modalpritems')  ",true )  ;
    }
 
    public function pr_itemsOnRow($row) {
        $item= $row->getDataItem() ;
        $row->add(new Label('pr_itemname',$item->itemname));
        $row->add(new Label('pr_itemcode',$item->item_code));
        $row->add(new TextInput('pr_itemqty', new Bind($item,'printqty') ));
        
    }
 
    public function delLabelForm($sender) {
        $this->_pritems=[]  ;
        $this->pr_itemsform->pr_items->Reload();
        $this->_printitems   =[];        
    }
    public function saveLabelForm($sender) {
        $items=[];
        foreach($this->_pritems as $it) {
            if($it->printqty > 0) {
               $items[] = $it; 
            }
        }
        $this->_pritems=[]  ;
        $this->pr_itemsform->pr_items->Reload();
        $this->_printitems   =[];    
          
       
        $ret = H::printItems($items  );   
        $user = \App\System::getUser() ;         
 
        
        if(intval($user->prtypelabel) == 0) {
        
           
            if($user->usemobileprinter == 1) {
                \App\Session::getSession()->printform =  $ret;
                $this->addJavaScript("     window.open('/index.php?p=App/Pages/ShowReport&arg=print')");
            } else {
                $this->pr_items_tag->setText($ret,true);
                $this->addJavaScript("   openModal('pr_items_pform') ",true);
            }
            return;
        }
        
        
        try {

            if(intval($user->prtypelabel) == 1) {
                if(strlen($ret)==0) {
                   $this->addJavaScript(" toastr.warning( 'Немає даних для  друку ' )   ");
                   return; 
                }
                $buf = \App\Printer::xml2comm($ret);
        
            }            
            if(intval($user->prtypelabel) == 2) {
                if(count($ret)==0) {
                   $this->addJavaScript(" toastr.warning( 'Немає даних для  друку ' )   ");
                   return; 
                }
                $buf = \App\Printer::arr2comm($ret);
        
            }            
            $b = json_encode($buf) ;
        
            $this->addJavaScript(" sendPSlabel('{$b}') ",true);
        } catch(\Exception $e) {
            $message = $e->getMessage()  ;
            $message = str_replace(";", "`", $message)  ;
            $message = str_replace("'", "`", $message)  ;
            $this->addJavaScript(" toastr.error( '{$message}' )         ");

        }               
    }
 
  
 
 
 
    //методы возврата для  callPM
    /**
    * Успешная операция
    * 
    * @param mixed $data     данные
    * @param mixed $success  сообщение  об успешной операции
    * @param mixed $warning  предупреждение
    */
      public function jsonOK($data=null,$success="",$warning=""){
         $ret= []; 
         if($data!==null) {
             $ret['data'] =  $data ;  
         }
         
         if(strlen($success)>0) {
             $ret['success'] = $success ;  
         }
      
         if(strlen($warning)>0) {
             $ret['warning'] =  $warning ;  
         }
  
         return json_encode($ret, JSON_UNESCAPED_UNICODE)   ;
      }
  
   /**
   * сообщение  об  ошибке
   * 
   * @param mixed $error
   */
   public function jsonError($error){  
         return json_encode(['error'=>$error], JSON_UNESCAPED_UNICODE) ;  
      }
           
    
           
    //методы для vue

    public function vonTextCust($args, $post=null) {

        $list =\App\Util::tokv(\App\Entity\Customer::getList($args[0], $args[1]??null));

        return json_encode($list, JSON_UNESCAPED_UNICODE);
    }

    public function vonTextItem($args, $post=null) {

        $list =\App\Util::tokv(\App\Entity\Item::findArrayAC($args[0], $args[1]??null, $args[2]??null));

        return json_encode($list, JSON_UNESCAPED_UNICODE);
    }

    public function vLoadService($args, $post=null) {

        $service_id =(int) $args[0];
        $ser =   \App\Entity\Service::load($service_id) ;
        $ret = [];
        if($ser != null) {
            $ret['service_id']   = $service_id;
            $ret['service_name'] = $ser->service_name;
            $ret['category'] = $ser->category;
            $ret['msr'] = $ser->msr;
            $ret['pureprice'] = $ser->getPurePrice();
            $ret['price'] = $ser->getPrice($args[1]);
            if($ret['pureprice'] > $ret['price']) {
                $ret['disc']  = number_format((1 - ($ret['price']/($ret['pureprice'])))*100, 1, '.', '') ;
            }

        }

        return json_encode($ret, JSON_UNESCAPED_UNICODE);

    }

    public function vLoadItem($args, $post=null) {
        $item_id=(int)$args[0];
        $p = strlen($post)==null ? array() : json_decode($post, true)  ;


        $item =   \App\Entity\Item::load($item_id) ;
        $ret = [];
        if($item != null) {
            $ret['item_id'] = $item_id;
            $ret['itemname'] = $item->itemname;

            $ret['price'] = $item->getPriceEx(array(
                 'pricetype'=>$p['pt']??0,
                 'store'=>$p['store'] ,
                 'customer'=>$p['customer']

            ));



       //     $ret['lastpartion'] = $item->getLastPartion(0, "", true); //последняя  закупка
            $ret['qtystock'] = $item->getQuantity(); // на  складе
            $ret['item_code'] = $item->item_code;
            $ret['useserial'] = $item->useserial;
            $ret['snumber'] = '';


            $ret['disc'] = '';
            $ret['pureprice'] = $item->getPurePrice();
            if($ret['pureprice'] > $ret['price']) {
                $ret['disc']  = number_format((1 - ($ret['price']/($ret['pureprice'])))*100, 1, '.', '') ;
            }
            if($ret['useserial']==1) {
               $ret['serials'] = $item->getSerials($p['store']); 
            }
                      
  

        }


        return json_encode($ret, JSON_UNESCAPED_UNICODE);
    }


    public function vSaveNewcust($args, $post=null) {
        $post=json_decode($post) ;

        $c = new  \App\Entity\Customer() ;
        $c->customer_name = $post->name;
        $c->phone =  $post->phone;
        $c->email =  $post->email;
        $c->type = $post->type ?? 0; 

        $c->save() ;
        $ret = array('customer_id'=>$c->customer_id) ;

        return json_encode($ret, JSON_UNESCAPED_UNICODE);
    }

    public function vSaveNewitem($args, $post=null) {

        $post=json_decode($post) ;

        $item = new  \App\Entity\Item()  ;
        $item->itemname = $post->itemname;
        $item->item_code = $post->item_code;
        $item->msr = $post->msr;
        $item->manufacturer = $post->brand;
        $item->cat_id = $post->cat_id;


        if ($item->checkUniqueArticle()==false) {
           return json_encode(array('error'=>'Такий артикул вже існує'), JSON_UNESCAPED_UNICODE);
        }

        if (strlen($item->item_code) == 0 ){
           $item->item_code =  \App\Entity\Item::getNextArticle();
        }

        $itemname = \App\Entity\Item::qstr($item->itemname);
        $code = \App\Entity\Item::qstr($item->item_code);
        $cnt = \App\Entity\Item::findCnt("item_id <> {$item->item_id} and itemname={$itemname} and item_code={$code} ");
        if ($cnt > 0) {

            return json_encode(array('error'=>'ТМЦ з такою назвою і артикулом вже існує'), JSON_UNESCAPED_UNICODE);

        }

        $item->save() ;

        $ret=array('item_id'=>$item->item_id) ;

        return json_encode($ret, JSON_UNESCAPED_UNICODE);
    }

    //загрузка  категорий  и брендов
    public function vLoadLists($args, $post) {
        $post = json_decode($post) ;
        $ret = [];
        if($post->cats ?? null) {
            $cats =  \App\Entity\Category::getList() ;
            $ret['cats'] =  \App\Util::tokv($cats) ;
        }
        if($post->brands ?? null) {
            $brands = \App\Entity\Item::getManufacturers(true) ;
            $ret['brands'] =  \App\Util::tokv($brands) ;
        }
        if($post->stores ?? null) {
            $stores = \App\Entity\Store::getList() ;
            $ret['stores'] =  \App\Util::tokv($stores) ;
        }
      
        if($post->mfs ?? null) {
            $mfs = \App\Entity\MoneyFund::getList() ;
            $ret['mfs'] =  \App\Util::tokv($mfs) ;
        }

        return $this->jsonOK($ret) ;
    }

    public function vLoadContracts($args, $post) {

        $ret=[];
        $ret['contracts'] =   \App\Util::tokv(\App\Entity\Contract::getList($args[0], $args[1]));


        return json_encode($ret, JSON_UNESCAPED_UNICODE);

    }

    
    public function getPriceByQty($args, $post=null) {
        $item = \App\Entity\Item::load((int)$args[0]) ;
        $args[1] = str_replace(',', '.', $args[1]) ;
        $price = $item->getPriceEx( ['quantity'=> $args[1] ]);

        return  $this->jsonOK($price);

    }
   
    public function vLoadCust($args, $post) {

        $ret=[];
        $info=[] ;
        $c = \App\Entity\Customer::load((int)$args[0]) ;
        if($c != null) {
            $info['customer_name'] = $c->customer_name;
            $info['disctext'] = '';
            $info['discount']  = $c->getDiscount()  ;
            $info['bonus']  = $c->getBonus()  ;
            if (doubleval($info['discount']) > 0) {
                $info['disctext'] =  "Постійна знижка {$info['discount']}%";
                $info['bonus'] =0;
            } else {
                if ($info['bonus'] > 0) {
                    $info['disctext'] = "Нараховано бонусів " . $info['bonus'];
                }
            }

        }
        $ret['custinfo'] = $info;


        return json_encode($ret, JSON_UNESCAPED_UNICODE);

    }

    

    /**
     * Вставляет  JavaScript  в  конец   выходного HTML потока
     * @param string $js Код  скрипта
     * @param mixed $docready Если  true  - вставка  после  загрузки  документа в  браузер
     */
    public function addJavaScript($js, $docready = false) {
        App::$app->getResponse()->addJavaScript($js, $docready);
    }
    
    /**
    * Добавление  javascript в AJAX вызовах
    * 
    * @param mixed $js
    */
    public function addAjaxJavaScript($js) {
         $this->addAjaxResponse($js) ; 
    }
    
    
   /**
    * добавляет  яваскрипт  в  конец  ответа на ajax  запрос
    *
    * @param mixed $js
    */
    protected function addAjaxResponse($js) {
        if (strlen($js) > 0) {
            App::$app->getResponse()->addAjaxResponse($js);
        }
    }    
  
   /**
   * вызов  JS фунуции после  ajax запроса
   * 
   * @param mixed $fnname
   * @param mixed $plist
   */
   protected function addAjaxAnswer($fnname,$plist=[]) {
       $js=["id"=>$this->id,"type"=>"Function","name"=> $fnname,"data"=> $plist];

       App::$app->getResponse()->addAjaxResponse($js);  
   }    
  
    protected function isAjaxRequest( ) {
       return App::$app->getRequest()->isAjaxRequest()   ;
    }   
}
