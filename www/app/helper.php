<?php

namespace App;

use App\Entity\User;
use ZCL\DB\DB as DB;

/**
 * Вспомагательный  класс  для  работы  с  бизнес-данными
 */
class Helper
{
    public const STAT_HIT_SHOP     = 1;     //посещение  онлайн  каталога
    public const STAT_ORDER_SHOP   = 2;     //заказы  в  онлайн каталоге
    public const STAT_VIEW_ITEM    = 3;     //просмотр товара
    public const STAT_PROMO        = 4;     //промо код
    public const STAT_NEW_SHOP     = 5;     //уникальнных  посетителей
    public const STAT_CARD_SHOP    = 6;     //позиций в  корзине
    public const STAT_DOC_ISEDITED = 7;     //редактируется документ
    public const STAT_DOC_TMP      = 8;     //временные  данные
    public const STAT_SUBS_FIRE    = 9;     //событие подписки

    private static $meta = array(); //кеширует метаданные

    /**
     * Выполняет  логин  в  систему
     *
     * @param mixed $login
     * @param mixed $password
     */
    public static function login($login, $password = null) {

        $user = User::getFirst("  userlogin=  " . User::qstr($login));

        if($user == null) {
            return null;
        }

        if($user->disabled == 1) {
            return null;
        }
     
 
        if($user->userpass == $password) {
            return $user;
        }
        if(strlen($password) > 0) {
            $b = password_verify($password, $user->userpass);
            return $b ? $user : null;
        }
        return null;
    }

    /**
     * Проверка  существования логина
     *
     * @param mixed $login
     */
    public static function existsLogin($login) {
        $list = User::find("  userlogin= " . User::qstr($login));

        return count($list) > 0;
    }

    public static function logout() {

        System::clean();
        
        setcookie("remember", '', 0);
        System::setUser(new \App\Entity\User());
        $_SESSION['user_id'] = 0;
        $_SESSION['userlogin'] = 'Гість';
        unset( $_SESSION['App_session']  ); 
        unset( $_SESSION['zippy_pagemanager']  ); //сериализованные  страницы фреймыорка

        Application::Redirect("\\App\\Pages\\UserLogin");


    }

    public static function generateMenu($meta_type) {
        $dir = '';
        $conn = \ZDB\DB::getConnect();
        $rows = $conn->Execute("select *  from metadata where meta_type= {$meta_type} and disabled <> 1 order  by  description ");
        $menu = array();
        $groups = array();
        $user = System::getUser();
        $arraymenu = array("groups" => array(), "items" => array());

        $aclview = explode(',', $user->aclview ?? '');
        foreach($rows as $meta_object) {
            $meta_id = $meta_object['meta_id'];

            if(!in_array($meta_id, $aclview) && $user->rolename != 'admins') {
                continue;
            }

            if(strlen($meta_object['menugroup']) == 0) {
                $menu[$meta_id] = $meta_object;
            } else {
                if(!isset($groups[$meta_object['menugroup']])) {
                    $groups[$meta_object['menugroup']] = array();
                }
                $groups[$meta_object['menugroup']][$meta_id] = $meta_object;
            }
        }
        switch($meta_type) {
            case 1:
                $dir = "Pages/Doc";
                break;
            case 2:
                $dir = "Pages/Report";
                break;
            case 3:
                $dir = "Pages/Register";
                break;
            case 4:
                $dir = "Pages/Reference";
                break;
            case 5:
                $dir = "Pages/Service";
                break;
        }


        foreach($menu as $item) {

            $arraymenu['items'][] = array('name' => $item['description'], 'link' => "/index.php?p=App/{$dir}/{$item['meta_name']}");
        }
        $i = 1;
        foreach($groups as $gname => $group) {

            $items = array();

            foreach($group as $item) {

                $items[] = array('name' => $item['description'], 'link' => "/index.php?p=App/{$dir}/{$item['meta_name']}");
            }


            $arraymenu['groups'][] = array('grname' => $gname, 'items' => $items, 'grtarget' => "#mn{$meta_type}grp{$i}", 'grtargetid' => "mn{$meta_type}grp{$i}");
            $i++;
        }

        return $arraymenu;
    }

    public static function generateSmartMenu() {

        $conn = \ZDB\DB::getConnect();
        $user = System::getUser();
        $smartmenu = $user->smartmenu;

        if(strlen($smartmenu) == 0) {
            return "";
        }

        $rows = $conn->Execute("select *  from  metadata  where disabled <> 1 and  meta_id in ({$smartmenu})   ");

        $textmenu = "";
        $aclview = explode(',', $user->aclview ?? '');

        foreach($rows as $item) {

            if(!in_array($item['meta_id'], $aclview) && $user->rolename != 'admins') {
                continue;
            }
            $icon = '';
            $dir = '';

            switch((int)$item['meta_type']) {
                case 1:
                    $dir = "Pages/Doc";
                    $icon = "<i class=\"nav-icon fa fa-file\"></i>";
                    break;
                case 2:
                    $dir = "Pages/Report";
                    $icon = "<i class=\"nav-icon fa fa-chart-bar\"></i>";
                    break;
                case 3:
                    $dir = "Pages/Register";
                    $icon = "<i class=\"nav-icon fa fa-list\"></i>";
                    break;
                case 4:
                    $dir = "Pages/Reference";
                    $icon = "<i class=\"nav-icon fa fa-book\"></i>";
                    break;
                case 5:
                    $dir = "Pages/Service";
                    $icon = "<i class=\"nav-icon fas fa-project-diagram\"></i>";
                    break;
            }

            $textmenu .= " <a class=\"btn btn-sm btn-outline-primary mb-1  \" href=\"/index.php?p=App/{$dir}/{$item['meta_name']}\">{$icon} {$item['description']}</a> ";
        }
        $role = \App\Entity\UserRole::load($user->role_id);

        $mod = self::modulesMetaData($role);
        $smartmenu = explode(',', $smartmenu);
        foreach($mod as $p) {
            if(in_array($p->meta_id, $smartmenu)) {
                $textmenu .= " <a class=\"btn btn-sm btn-outline-primary mb-1 mr-2\" href=\"/index.php?p=App/Modules{$p->meta_name}\">  <i class=\"nav-icon fa fa-puzzle-piece\"></i> {$p->description}</a> ";
            }
        }
        return $textmenu;
    }

    //метаданные   модулей
    public static function modulesMetaData($role) {

        $modules = \App\System::getOptions("modules");

        $mdata = array();
        if(($modules['note'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'note') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10000, 'meta_name' => "/Note/Pages/Main", 'meta_type' => 6, 'description' => "База знань"));
            }
        }


        if(($modules['shop'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'shop') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10002, 'meta_name' => "/Shop/Pages/Admin/ProductList", 'meta_type' => 6, 'description' => "Товари в онлайн каталозі"));
            }
        }


        if(($modules['wc'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'wc') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10009, 'meta_name' => "/WC/Orders", 'meta_type' => 6, 'description' => "Замовлення (WC)"));
            }
        }
        if(($modules['wc'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'wc') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10010, 'meta_name' => "/WC/Items", 'meta_type' => 6, 'description' => "Товари (WC)"));
            }
        }

        if(($modules['promua'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'promua') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10015, 'meta_name' => "/PU/Orders", 'meta_type' => 6, 'description' => "Замовлення (PU)"));
            }
        }

        if(($modules['issue'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'issue') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10014, 'meta_name' => "/Issue/Pages/IssueList", 'meta_type' => 6, 'description' => "Завдання (Проекти)"));
            }
        }
        if(($modules['issue'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'issue') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10017, 'meta_name' => "/Issue/Pages/ProjectList", 'meta_type' => 6, 'description' => "Проекти",));
            }
        }

        if(($modules['ocstore'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'ocstore') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10005, 'meta_name' => "/OCStore/Orders", 'meta_type' => 6, 'description' => "Замовлення (Опенкарт)"));
            }
        }
        if(($modules['ocstore'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'ocstore') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10018, 'meta_name' => "/OCStore/Items", 'meta_type' => 6, 'description' => "Товари (Опенкарт)"));
            }
        }
        if(($modules['checkbox'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'checkbox') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10020, 'meta_name' => "/CB/XRep", 'meta_type' => 6, 'description' => "Х-Звіт"));
            }
        }
        if(($modules['vkassa'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'vkassa') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10021, 'meta_name' => "/VK/XRep", 'meta_type' => 6, 'description' => "Х-Звіт"));
            }
        }
        if(($modules['ppo'] ?? 0) == 1) {
            if($role->rolename == 'admins' || strpos($role->modules, 'ppo') !== false) {
                $mdata[] = new \App\Entity\MetaData(array('meta_id' => 10022, 'meta_name' => "/PPO/XRep", 'meta_type' => 6, 'description' => "Х-Звіт"));
            }
        }
      
        return $mdata;
    }

    public static function loadEmail($template, $keys = array()) {
        global $logger;

        $templatepath = _ROOT . 'templates/email/' . $template . '.tpl';
        if(file_exists($templatepath) == false) {

            $logger->error($templatepath . " is wrong");
            return "";
        }

        $template = @file_get_contents($templatepath);

        $m = new \Mustache_Engine();
        $template = $m->render($template, $keys);

        return $template;
    }

    /**
    * deprecated
    * 
    * @param mixed $emailto
    * @param mixed $text
    * @param mixed $subject
    */
    public static function sendLetter($emailto, $text, $subject = "") {
        global $_config;

   

        $emailfrom = $_config['smtp']['emailfrom'];
        if(strlen($emailfrom) == 0) {
            $emailfrom = $_config['smtp']['user'];

        }

        try {

            $mail = new \PHPMailer\PHPMailer\PHPMailer();

            if($_config['smtp']['usesmtp'] == true) {
                $mail->isSMTP();
                $mail->Host = $_config['smtp']['host'];
                $mail->Port = $_config['smtp']['port'];
                $mail->Username = $_config['smtp']['user'];
                $mail->Password = $_config['smtp']['pass'];
                $mail->SMTPAuth = true;
                if($_config['smtp']['tls'] == true) {
                    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                }
            }


            $mail->setFrom($emailfrom);
            $mail->addAddress($emailto);
            $mail->Subject = $subject;
            $mail->msgHTML($text);
            $mail->CharSet = "UTF-8";
            $mail->IsHTML(true);
            //  $d = $mail->send() ;
            if($mail->send() === false) {
                System::setErrorMsg($mail->ErrorInfo);
                self::logerror($mail->ErrorInfo) ;
            } else {
                //  System::setSuccessMsg('E-mail відправлено');
            }
        } catch(\Exception $e) {
            System::setErrorMsg($e->getMessage());
            self::logerror($e->getMessage()) ;
        }

        /*
          $from_name = '=?utf-8?B?' . base64_encode("Онлайн каталог") . '?=';
          $subject = '=?utf-8?B?' . base64_encode($subject) . '?=';
          mail(
          $emailto,
          $subject,
          $text,
          "From: " . $from_name." <{$_config['smtp']['emailfrom']}>\r\n".
          "Content-type: text/html; charset=\"utf-8\""
          );
         */
    }

    /**
     * Запись  файла   в БД
     *
     * @param mixed $file
     * @param mixed $itemid ID  объекта
     * @param mixed $itemtype тип  объекта (документ - 0 )
     */
    public static function addFile($file, $itemid, $comment, $itemtype = 0) {
        $itemid= (int) $itemid;
        $itemtype= (int) $itemtype;

        $conn = DB::getConnect();
        $filename = $file['name'];
        $imagedata = getimagesize($file["tmp_name"]);
        $mime = is_array($imagedata) ? $imagedata['mime'] : "";

        if(strpos($filename, '.pdf') > 0) {
            $mime = "application/pdf";
        }

        $data = file_get_contents($file['tmp_name']);
       
        if(strlen($data) > (1024*1024*4) ) {
           // throw new \Exception('Розмір файлу більше 4M');
           return 0;
        }        
        $user=\App\System::getUser() ;
        $comment = $conn->qstr($comment);
        $filename = $conn->qstr($filename);
        $sql = "insert  into files (item_id,filename,description,item_type,mime,user_id) values ({$itemid},{$filename},{$comment},{$itemtype},'{$mime}',{$user->user_id}) ";
        $conn->Execute($sql);
        $id = $conn->Insert_ID();

     

        $data = $conn->qstr($data);
        $sql = "insert  into filesdata (file_id,filedata) values ({$id},{$data}) ";
        $conn->Execute($sql);
        return $id;
    }

    /**
     * список  файлов  прикрепленных  к  объекту
     *
     * @param mixed $item_id
     * @param mixed $item_type
     */
    public static function getFileList($item_id, $item_type = 0) {
        $item_id= (int) $item_id;
        $item_type= (int) $item_type;

        $conn = \ZDB\DB::getConnect();
        $rs = $conn->Execute("select * from files where item_id={$item_id} and item_type={$item_type} ");
        $list = array();
        foreach($rs as $row) {
            $item = new \App\DataItem();
            $item->file_id = (int)$row['file_id'];
            $item->user_id = (int)$row['user_id'];
            $item->filename = $row['filename'];
            $item->description = $row['description'];
            $item->mime = $row['mime'];

            $list[] = $item;
        }

        return $list;
    }

    /**
     * удаление  файла
     *
     * @param mixed $file_id
     */
    public static function deleteFile($file_id) {
        $file_id= (int) $file_id;
        $conn = \ZDB\DB::getConnect();
        $conn->Execute("delete  from  files  where  file_id={$file_id}");
        $conn->Execute("delete  from  filesdata  where  file_id={$file_id}");
    }

    /**
     * Возвращает  файл  и  его  содержимое
     *
     * @param mixed $file_id
     */
    public static function loadFile($file_id) {
        $file_id= (int) $file_id;
        $conn = \ZDB\DB::getConnect();
        $rs = $conn->Execute("select filename,filedata,mime from files join filesdata on files.file_id = filesdata.file_id  where files.file_id={$file_id}  ");
        foreach($rs as $row) {
            return $row;
        }

        return null;
    }

    /**
     * возварщает список  документов
     *
 
     */
    public static function getDocTypes() {
        $conn = \ZDB\DB::getConnect();
        $groups = array();

        $rs = $conn->Execute('SELECT description,meta_id FROM   metadata where meta_type = 1 order by description');
        foreach($rs as $row) {
            $groups[$row['meta_id']] = $row['description'];
        }
        return $groups;
    }

    /**
     * возварщает запись  метаданных
     *
     * @param mixed $id
     */
    public static function getMetaType(int $id) {
        if(is_array(self::$meta[$id] ?? null) == false) {
            $conn = DB::getConnect();
            $sql = "select * from   metadata where meta_id = " . $id;
            self::$meta[$id] = $conn->GetRow($sql);
        }

        return self::$meta[$id];
    }

    /**
     * логгирование
     *
     * @param mixed $msg
     */
    public static function logdebug($msg) {
        global $logger;
        $logger->debug($msg);
    }
    /**
     * логгирование
     *
     * @param mixed $msg
     */
    public static function log($msg) {
        global $logger;
        $logger->info($msg);
    }

    /**
     * логгирование    ошибок
     *
     * @param mixed $msg
     */
    public static function logerror($msg) {
        global $logger;
        $logger->error($msg);
    }

    /**
     * Возвращает склад  по  умолчанию
     *
     */
    public static function getDefStore() {
        $user = System::getUser();
        if($user->defstore > 0) {
            return $user->defstore;
        }
        $st = \App\Entity\Store::getList();
        if(count($st) > 0) {
            $keys = array_keys($st);
            return $keys[0];
        }
        return 0;
    }

    /**
     * Возвращает тип оплаты  по  умолчанию
     *
     */
    public static function getDefPayType() {
        $user = System::getUser();
   
        return intval($user->defpaytype);
      

     
    }
   /**
     * Возвращает расчетный счет  по  умолчанию
     *
     */
    public static function getDefMF() {
        $user = System::getUser();
        if($user->defmf > 0) {
            return $user->defmf;
        }

        $st = \App\Entity\MoneyFund::getList();
        if(count($st) > 0) {
            $keys = array_keys($st);
            return $keys[0];
        }
        return 0;
    }

    /**
     * источники  продаж
     *
     */
    public static function getSaleSources() {
        $common = System::getOptions("common");
        if(!is_array($common)) {
            $common = array();
        }
        $salesourceslist = $common['salesources'] ??'';
        if(is_array($salesourceslist) == false) {
            $salesourceslist = array();
        }
        $slist = array();
        foreach($salesourceslist as $s) {
            $slist[$s->id] = $s->name;
        }
        return $slist;
    }

    /**
     * Возвращает источник продаж  по  умолчанию
     *
     */
    public static function getDefSaleSource() {
        $user = System::getUser();
        if($user->defsalesource > 0) {
            return $user->defsalesource;
        }

        $slist = Helper::getSaleSources();

        if(count($slist) > 0) {
            $keys = array_keys($slist);
            return $keys[0];
        }
        return 0;
    }

    /**
     * Возвращает первый тип  цен  как  по  умолчанию
     *
     */
    public static function getDefPriceType() {

        $pt = \App\Entity\Item::getPriceTypeList();
        if(count($pt) > 0) {
            $keys = array_keys($pt);
            return $keys[0];
        }
        return 0;
    }

    /**
     * Форматирование количества
     *
     * @param mixed $qty
     * @param mixed $check    убрать нули после  запятой (для печати в  чеках)
     * @return mixed
     */
    public static function fqty($qty,$check=false) {
        if(strlen('' . $qty) == 0) {
            return '';
        }
        if(is_numeric($qty) && abs($qty) < 0.0005) {
            $qty = 0;
        }
        $qty = str_replace(',', '.', $qty);
        $qty = preg_replace("/[^0-9\.\-]/", "", $qty);

        $common = System::getOptions("common");
        if($common['qtydigits'] > 0) {
            
           $r = number_format(doubleval($qty), $common['qtydigits'], '.', '');
           if($check) {
             $r= rtrim($r,'0') ;
             $r= rtrim($r,'0') ;
             $r= rtrim($r,'0') ;
             $r= rtrim($r,'.') ;
             
           }
           return $r;
           
        } else {
            return intval($qty);
        }
    }

    /**
     * форматирование  сумм  c  одной   цифрой  после  зарятой
     * например  для  сккидок
     * @param mixed $am
     * @return mixed
     */
    public static function fa1($am) {
        if(strlen($am) == 0) {
            return '';
        }
        if(is_numeric($am) && abs($am) < 0.005) {
            $am = 0;
        }

        $am = str_replace(',', '.', $am);

        $am = preg_replace("/[^0-9\.\-]/", "", $am);
        $am = trim($am);


        $am = doubleval($am);
        return @number_format($am, 1, '.', '');

    }

    /**
     * форматирование  сумм    с копейками
     *
     * @param mixed $am
     * @return mixed
     */
    public static function fa($am) {
        if(strlen($am ?? '') == 0) {
            return '';
        }
        if(is_numeric($am) && abs($am) < 0.005) {
            $am = 0;
        }
        $am = str_replace(',', '.', $am);
        $am = preg_replace("/[^0-9\.\-]/", "", $am);
        $am = trim($am);

        $am = doubleval($am);

        $common = System::getOptions("common");
        if($common['amdigits'] == 1) {
            return number_format($am, 2, '.', '');
        }
        if($common['amdigits'] == 5) {
            $am = round($am * 20) / 20;
            return number_format($am, 2, '.', '');
        }
        if($common['amdigits'] == 10) {
            $am = round($am * 10) / 10;
            return number_format($am, 2, '.', '');
        }

        return round($am);
    }

    /**
     * форматирование  сумм  c нулями  при  продаже
     *
     * @param mixed $am
     * @return mixed
     */
    public static function fasell($am) {
        $common = \App\System::getOptions("common");
        $ret = self::fa($am); 
        if (($common['sellcheck'] ?? 0) !=1   ) { 
            return $ret;
        }
        

        $ret = doubleval($ret);
        $ret = number_format($ret, 2, '.', '');

        return $ret;

    }

    /**
     * форматирование дат
     *
     * @return mixed
     */
    public static function fd($date) {
        if($date > 0) {
            $dateformat = System::getOption("common", 'dateformat');
            if(strlen($dateformat) == 0) {
                $dateformat = 'd.m.Y';
            }

            return date($dateformat, $date);
        }

        return '';
    }

    /**
     * форматирование  даты и времени
     *
     * @param mixed $date
     * @return mixed
     */
    public static function fdt($date, $seconds = false) {
        if($date > 0) {
            $dateformat = System::getOption("common", 'dateformat');
            if(strlen($dateformat) == 0) {
                $dateformat = 'd.m.Y';
            }

            return $seconds ? date($dateformat . ' H:i:s', $date) : date($dateformat . ' H:i', $date);
        }

        return '';
    }

    /**
     * форматирование  времени
     * @param mixed $date
     * @return mixed
     */
    public static function ft($date) {
        return date(' H:i', $date);
    }

    /**
     * возвращает  данные  фирмы.  Учитывает  филиал  если  задан
     */
    public static function getFirmData(  $branch_id = 0) {
        
         
        $data = System::getOptions("firm");
 

        if($branch_id > 0) {
            $branch = \App\Entity\Branch::load($branch_id);

            if(strlen($branch->address) > 0) {
                $data['address'] = $branch->address;
            }
            if(strlen($branch->phone) > 0) {
                $data['phone'] = $branch->phone;
            }
        }
      
        return $data;
    }

    /**
     * возвращает размер при пагинации
     *
     * @param mixed $pagesize
     * @return mixed
     */
    public static function getPG($pagesize = 0) {


        if($pagesize > 0) {
            return $pagesize;
        }
        $user = \App\System::getUser();
        if($user->pagesize > 0) {
            return $user->pagesize;
        }
        return 25;
    }

    /**
     * длина  номера  телефона
     *
     */
    public static function PhoneL() {

        $phonel = System::getOption("common", 'phonel');
        if($phonel > 0) {
            return $phonel;
        }
        return 10;
    }

    /**
     * список валют
     *
     */
    public static function getValList() {
        $val = \App\System::getOptions("val");
        if(!is_array($val['vallist'])) {
            $val['vallist'] = array();
        }
        $list = array();
        foreach($val['vallist'] as $v) {
            $list[$v->code] = $v->name;
        }

        return $list;
    }

    /**
     * название  валюты
     *
     * @param mixed $vn
     * @return mixed
     */
    public static function getValName($vn) {
        if($vn == 'Гривня') {
            return 'UAH';
        }
        if($vn == 'Долар') {
            return 'USD';
        }
        if($vn == 'Євро') {
            return 'EUR';
        }
        if($vn == 'Рубль') {
            return 'RUB';
        }
        if($vn == 'Лей') {
            return 'MDL';
        }
    }

    public static function exportXML($xml, $filename) {
        header("Content-type: text/xml");
        header("Content-Disposition: attachment;Filename={$filename}");
        header("Content-Transfer-Encoding: binary");

        echo $xml;
        die;
    }


    public static function exportJson(array $data, $filename) {
      
        $json =  json_encode($data, JSON_UNESCAPED_UNICODE)  ;
        
        header("Content-type: text/json");
        header("Content-Disposition: attachment;Filename={$filename}");
        header("Content-Transfer-Encoding: binary");

        echo $json;
        die;
    }

   
    public static function exportExcel($data, $header, $filename) {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        $sheet = $spreadsheet->getActiveSheet();

        foreach($header as $k => $v) {

            $sheet->setCellValue($k, $v);
            $sheet->getStyle($k)->applyFromArray([
                'font' => [
                    'bold' => true
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'wrapText' => false,
                ]
            ]);
        }

        foreach($data as $k => $v) {
             
            if(is_array($v)) {
                $v['format']   = $v['format'] ??'';
                $v['bold']     = $v['bold'] ??'';
                $v['align']    = $v['align'] ??'';
   
                $c = $sheet->getCell($k);
                $style = $sheet->getStyle($k);
                if($v['format'] == 'date') {
                    $v['value'] = date('d/m/Y', $v['value']);
                    $c->setValue($v['value']);
                    $style->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_DATE_DDMMYYYY);
                } else {
                    if($v['format'] == 'number') {
                        $c->setValueExplicit($v['value'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
                    } else {
                        $c->setValueExplicit($v['value'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    }
                }
                if($v['bold'] == true) {
                    $style->getFont()->setBold(true);
                }
                if($v['align'] == 'right') {
                    $style->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
                }
            } else {
                //  $sheet->setCellValue($k, $v );
                $c = $sheet->getCell($k);
                $c->setValue($v);
                $c->setValueExplicit($v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }

        /*
          $sheet->getStyle('A1')->applyFromArray([
          'font' => [
          'name' => 'Arial',
          'bold' => true,
          'italic' => false,
          'underline' => Font::UNDERLINE_DOUBLE,
          'strikethrough' => false,
          'color' => [
          'rgb' => '808080'
          ]
          ],
          'borders' => [
          'allBorders' => [
          'borderStyle' => Border::BORDER_THIN,
          'color' => [
          'rgb' => '808080'
          ]
          ],
          ],
          'alignment' => [
          'horizontal' => Alignment::HORIZONTAL_CENTER,
          'vertical' => Alignment::VERTICAL_CENTER,
          'wrapText' => true,
          ]
          ]);

         */
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $writer->save('php://output');
        die;
    }

    public static function exportExcelFromCSV($csvfile) {

        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Csv();

        $spreadsheet = $reader->loadSpreadsheetFromString(file_get_contents($csvfile));

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . "fromcsv.xlsx" . '"');
        $writer->save('php://output');
        die;


    }

    public static function exportCSV($csvfile,$filename) {

        $size = filesize($csvfile);
      
        header('Content-Type: text/csv');
        header('Content-Length: '.$size);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        readfile($csvfile);
        flush() ;
        unlink($csvfile);
        die;


    }
    /**
     * Получение  данных с  таблицы ключ-значение
     *
     * @param mixed $key
     * @return mixed
     */

    public static function getKeyVal($key, $def = "") {
        if(strlen($key) == 0) {
            return;
        }
        $conn = \ZDB\DB::getConnect();

        $ret = $conn->GetOne("select vald from  keyval  where  keyd=" . $conn->qstr($key));

        if(strlen($ret??'') == 0) {
            $ret = "";
        }

        if($ret == '' && $def != '') {
            $ret = $def;
        }

        return $ret;
    }

    public static function getKeyValInt($key, $def = 0): int {

        $ret = intval(self::getKeyVal($key));
        if($ret == 0 && $def != 0) {
            $ret = $def;
        }
        return $ret;
    }

    public static function getKeyValBool($key): bool {

        $ret = self::getKeyVal($key);
        if($ret === true || $ret === "true" || $ret === "TRUE" || $ret === 1 || $ret === "1") {
            return true;
        }

        return false;
    }

    /**
     * Вставка  данных в  таблицу ключ-значение
     *
     * @param mixed $key
     * @param mixed $data
     * @return mixed
     */
    public static function setKeyVal($key, $data = null) {
        if(strlen($key) == 0) {
            return;
        }
        $conn = \ZDB\DB::getConnect();
        $conn->Execute("delete  from  keyval  where  keyd=" . $conn->qstr($key));
        if($data === null) {
            return;
        }
        $conn->Execute("insert into keyval  (  keyd,vald)  values (" . $conn->qstr($key) . "," . $conn->qstr($data) . ")");


    }

    /**
     * Вставка  данных  в  таблицу  статистики
     *
     * @param int $cat
     * @param int $key
     * @param int $data
     * @return mixed
     */
    public static function insertstat(int $cat, int $key, int $data) {
        if($cat == 0) {
            return;
        }

        $conn = \ZDB\DB::getConnect();
        $dt = $conn->DBTimeStamp(time());
        $conn->Execute("insert into stats  ( category, keyd,vald,dt)  values ({$cat},{$key},{$data},{$dt})");


    }

    /**
     * Печать  этикеток     
     *
     * @param array $items  ТМЦ
     * @param array $tags  дополнительные поля
     */
    public static function printItems(array $items,   array $tags = []) {
        $user = \App\System::getUser();

        $printer = \App\System::getOptions('printer');
      
         
        $htmls = "";
        $rows = [];
        
        
        if($user->prtypelabel == 0) {
            $report = new \App\Report('item_tag.tpl');
        }
        if($user->prtypelabel == 1) {
            $report = new \App\Report('item_tag_ps.tpl');
        }
        if($user->prtypelabel == 2) {
            $report = new \App\Report('item_tag_ts.tpl');
        }
        foreach($items as $item) {
            if(intval($item->item_id) == 0) {
                continue;
            }
        
            $header = [];
         

            if(strlen($item->shortname) > 0) {
                $header['name'] = $item->shortname;
            } else {
                $header['name'] = $item->itemname;
            }

            $header['name'] = str_replace("'", "`", $header['name']);
            
            $header['description'] = str_replace("'", "`", $item->description);

            $header['docnumber'] = $tags['docnumber'] ?? "";

            $header['isprice'] = $printer['pprice'] == 1;
            $header['isarticle'] = $printer['pcode'] == 1;
            $header['isbarcode'] = false;
            $header['isqrcode'] = false;
            $header['isweight'] = $item->isweight ==1 && $item->quantity > 0 ;


            $header['article'] = $item->item_code;
            $header['garterm'] = $item->getTerm();
            $header['country'] = $item->country;
            $header['brand'] = $item->manufacturer;
            $header['notes'] = $item->notes;
            $header['quantity'] = $item->quantity;


            if(strlen($item->url) > 0 && $printer['pqrcode'] == 1) {
               
                if($user->prtypelabel == 0) {
                    $writer = new \Endroid\QrCode\Writer\PngWriter();

                    $qrCode = new \Endroid\QrCode\QrCode($item->url);

                    $qrCode->setSize(500);
                    $qrCode->setMargin(5);

                    $result = $writer->write($qrCode);

                    $dataUri = $result->getDataUri();
                    $header['qrcodeattr'] = "src=\"{$dataUri}\"  ";
                }
                $header['qrcode'] = $item->url;
                $header['isqrcode'] = true;

            }


            if($printer['pbarcode'] == 1) {

                $barcode = $item->bar_code;
                if(strlen($barcode) == 0) {
                    $barcode = $item->item_code;
                }   
                $header['barcode'] = $barcode;
                $header['isbarcode'] = true;                 
                
                if(strlen($barcode) > 0) {
                   if($user->prtypelabel == 0) {
                        try{
                            $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
                            $da = " src=\"data:image/png;base64," . base64_encode($generator->getBarcode($barcode, $printer['barcodetype'])) . "\"";
                            $header['barcodeattr'] = $da;
                            $header['barcodewide'] = \App\Util::addSpaces($barcode);
                         
                        } catch (\Throwable $e) {
                           Helper::logerror("barcode: ".$e->getMessage()) ;
                        }
                   }
                }
            }

            $header['price'] = self::fa($item->getPrice($printer['pricetype']));
            if(doubleval($item->price) > 0) {
                $header['price'] = self::fa($item->price);  //по  документу
            }


            $qty = intval($item->getQuantity());


            $printqty = intval($item->printqty);
            if($printqty == 0) { //не печатать
               continue;
            }

            $qty = $printqty;
             
            if($item->isweight ==1) {
                $qty = 1;  //весовой товар
            }
            
            
            //кастомные поля
            foreach($item->getcf() as $cf){
             //  $v=  str_replace("\"", "`", $v);
             //  $v=  str_replace("'", "`", $v);
               $header['cf_'.$cf->code]  = $cf->val; 
            }
            
            if($user->prtypelabel == 2) {
                $header['name'] = str_replace("\"", "`", $header['name']??'');
                $header['description'] = str_replace("\"", "`", $header['description']??'');
                $header['qrcode'] = str_replace("\"", "`", $header['qrcode']??'');
                $header['brand'] = str_replace("\"", "`", $header['brand']??'');
            
                if(intval($user->pwsymlabel)==0) $user->pwsymlabel =32;
                $nm=  $header['name'] ;
            
                if( mb_strlen($nm)  > $user->pwsymlabel  ) {
                    $header['name'] = mb_substr($nm, 0, $user->pwsymlabel);
                    $header['name2'] = mb_substr($nm, 32, $user->pwsymlabel);
                }


                $text = $report->generate($header, false);

                $r = explode("\n", $text);

                for($i = 0; $i < intval($qty); $i++) {

                    foreach($r as $row) {
                        $row = str_replace("\n", "", $row);
                        $row = str_replace("\r", "", $row);
                        $row = trim($row);
                        if($row != "") {
                           $rows[] = $row;  
                        }
                    }
                }

            } else {
                for($i = 0; $i < intval($qty); $i++) {
                    $htmls = $htmls . $report->generate($header);
                }
            }           
         

        }
        

        if($user->prtypelabel == 2) {
            return $rows;
        } else {
            $htmls = str_replace("\'", "", $htmls);
            return $htmls;
        }
    }

   
    /**
    * "соль" для  шифрования
    */
    public static function getSalt() {
        $salt = self::getKeyVal('salt');
        if(strlen($salt ?? '') == 0) {
            $salt = '' . rand(1000, 999999);
            self::setKeyVal('salt', $salt);
        }
        return $salt;
    }

    /**
     * шифрование по паролю
     *
     * @param mixed $data
     * @param mixed $password
     */
    public static function encrypt($data, $password) {

        // Storingthe cipher method
        $ciphering = "AES-128-CTR";

        // Using OpenSSl Encryption method
        $iv_length = openssl_cipher_iv_length($ciphering);
        $options = 0;

        // Non-NULL Initialization Vector for encryption
        $iv = substr(md5($password), $iv_length);


        // Using openssl_encrypt() function to encrypt the data
        $encryption = openssl_encrypt($data, $ciphering, $password, $options, $iv);

        return $encryption;

    }

    /**
     * дешифрование
     *
     * @param mixed $data
     * @param mixed $password
     */
    public static function decrypt($data, $password) {
        // Storingthe cipher method
        $ciphering = "AES-128-CTR";

        // Using OpenSSl Encryption method
        $iv_length = openssl_cipher_iv_length($ciphering);
        $options = 0;

        // Non-NULL Initialization Vector for encryption
        $iv = substr(md5($password), $iv_length);

        $decryption = openssl_decrypt($data, $ciphering, $password, $options, $iv);

        return $decryption;
    }
 
    /**
    * загрузка  с интернета (file_get_content не  всегда  работает)
    * 
    * @param mixed $url
    * @return   данные  или  false
    */
    public static function getContent($url) {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
       
            CURLOPT_SSL_VERIFYPEER => false 
         
            
        ]);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
       unset($ch);
   
        if ($err) {
           \App\Helper::logerror("cURL Error #:" . $err) ;
       
            return false;
        }     
        if ($status_code >= 400) {
           \App\Helper::logerror("cURL HTTP code #:" . $status_code) ;
       
            return false;
        } 
        
        
        return $response;        
    }
 
 
    /**
    * очистка неактуальных данных
    * 
    */
    public static function cleanDB() {
       $last =  intval(\App\Helper::getKeyVal('lastcleandb'));
       if(date('W') === date('W', $last)) {
           return;
       }
       $options=\App\System::getOptions('common' ) ;
       
        \App\Helper::setKeyVal('lastcleandb', time()) ;
        $conn = \ZDB\DB::getConnect()  ;
 
        //очищаем  уведомления
            $dt = $conn->DBDate(strtotime('-1 month', time())) ;
            $conn->Execute("delete  from notifies  where  dateshow < ". $dt) ;
            
          
            //очистка товаров у поставщика
            $days = $options['ci_clean'] ?? 0;
            if($days >0) {
                $conn->Execute("delete from custitems where  updatedon <  ". $conn->DBDate( strtotime("-{$days} day"))  ) ;
                $conn->Execute("optimize table custitems ")   ;
          
            }  
            

            //очищаем статистику
            $dt = $conn->DBDate(strtotime('-12 month', time())) ;
            $conn->Execute("delete  from stats  where category not in   (4) and  dt < ". $dt) ;
            $conn->Execute(" OPTIMIZE TABLE stats  " ) ;
            $conn->Execute("optimize table substitems ")   ;
            $conn->Execute(" OPTIMIZE TABLE crontask  " ) ;
        
        
                 
 
    }
 
    /**
     * выполняет перенос  данных на  новой  версии
     *
     */
    public static function migration() {
        global $logger;
        $conn = \ZDB\DB::getConnect();

        $vdb=\App\System::getOptions('version',true ) ;
        $common=\App\System::getOptions('common' ) ;
     
        $migrationbonus = \App\Helper::getKeyVal('migrationbonus'); 
        if($migrationbonus != "done" &&version_compare($vdb,'6.11.0')>=0  )    {
            Helper::log("Міграція бонус");
            $conn->BeginTrans();
            try {
                $conn->Execute("delete from custacc where optype=1 ");

                $conn->Execute("INSERT INTO custacc (amount,document_id,customer_id,optype,createdon) 
                                  SELECT bonus,document_id, customer_id,1,paydate FROM paylist_view WHERE  paytype=1001 AND  customer_id IS NOT null;     ");


                \App\Helper::setKeyVal('migrationbonus', "done");
                $conn->CommitTrans();

            } catch(\Throwable $ee) {
                
                $conn->RollbackTrans();
                System::setErrorMsg($ee->getMessage());
                $logger->error($ee->getMessage());
                return;
            }


        }


        $migrationbalans = \App\Helper::getKeyVal('migrationbalans'); //6.11.2
        if($migrationbalans != "done" && version_compare($vdb,'6.11.0')>=0) {
            Helper::log("Міграція баланс");
            //  + контрагента (active)  - наш кредитовый  долг
            //  - контрагента (passive)  - наш дебетовый  долг
            $conn->BeginTrans();
            try {
                $conn->Execute("delete from custacc where optype=2 or optype=3 ");

                $sql = "SELECT
                          COALESCE(SUM((CASE WHEN (d.meta_name IN ('InvoiceCust', 'GoodsReceipt', 'IncomeService')) THEN d.payed WHEN ((d.meta_name = 'OutcomeMoney') AND
                              (d.content LIKE '%<detail>2</detail>%')) THEN d.payed WHEN (d.meta_name = 'RetCustIssue') THEN d.payamount ELSE 0 END)), 0) AS s_passive,
                          COALESCE(SUM((CASE WHEN (d.meta_name IN ('IncomeService', 'GoodsReceipt')) THEN d.payamount WHEN ((d.meta_name = 'IncomeMoney') AND
                              (d.content LIKE '%<detail>2</detail>%')) THEN d.payed WHEN (d.meta_name = 'RetCustIssue') THEN d.payed ELSE 0 END)), 0) AS s_active,
                          COALESCE(SUM((CASE WHEN (d.meta_name IN ('GoodsIssue', 'TTN', 'PosCheck', 'OrderFood', 'ServiceAct')) THEN d.payamount WHEN ((d.meta_name = 'OutcomeMoney') AND
                              (d.content LIKE '%<detail>1</detail>%')) THEN d.payed WHEN (d.meta_name = 'ReturnIssue') THEN d.payed ELSE 0 END)), 0) AS b_passive,
                          COALESCE(SUM((CASE WHEN (d.meta_name IN ('GoodsIssue', 'Order', 'PosCheck', 'OrderFood', 'Invoice', 'ServiceAct')) THEN d.payed WHEN ((d.meta_name = 'IncomeMoney') AND
                              (d.content LIKE '%<detail>1</detail>%')) THEN d.payed WHEN (d.meta_name = 'ReturnIssue') THEN d.payamount ELSE 0 END)), 0) AS b_active,
                          d.customer_id , d.document_id
                        FROM documents_view d
                        WHERE d.state NOT IN (0, 1, 2, 3, 15, 8, 17)
                        AND d.customer_id > 0 
                      
                        GROUP BY d.customer_id,d.document_id order  by d.document_id";

                foreach($conn->Execute($sql) as $row) {
                    $s_active = doubleval($row['s_active']);
                    $s_passive = doubleval($row['s_passive']);
                    $b_active = doubleval($row['b_active']);
                    $b_passive = doubleval($row['b_passive']);

                    //  if($s_active != $s_passive) {
                    if($s_active > 0) {
                        $conn->Execute("insert into custacc (customer_id,document_id,optype,amount) values ({$row['customer_id']},{$row['document_id']},3,{$s_active})  ");
                    }
                    if($s_passive > 0) {
                        $s_passive = 0 - $s_passive;
                        $conn->Execute("insert into custacc (customer_id,document_id,optype,amount) values ({$row['customer_id']},{$row['document_id']},3,{$s_passive})  ");
                    }
                    // }
                    //  if($b_active != $b_passive) {

                    if($b_active > 0) {
                        $conn->Execute("insert into custacc (customer_id,document_id,optype,amount) values ({$row['customer_id']},{$row['document_id']},2,{$b_active})  ");
                    }
                    if($b_passive > 0) {
                        $b_passive = 0 - $b_passive;
                        $conn->Execute("insert into custacc (customer_id,document_id,optype,amount) values ({$row['customer_id']},{$row['document_id']},2,{$b_passive})  ");
                    }
                    //  }


                }

                \App\Helper::setKeyVal('migrationbalans', "done");
                $conn->CommitTrans();

            } catch(\Throwable $ee) {
              
                $conn->RollbackTrans();
                System::setErrorMsg($ee->getMessage());
                $logger->error($ee->getMessage());
                return;
            }
        }
       
        $migration6118 = \App\Helper::getKeyVal('migration6118'); 
        if($migration6118 != "done"  ) {
            Helper::log("Міграція 6118");
         
            \App\Helper::setKeyVal('migration6118', "done");           
        
            try {
          
                 
                 $w=  $conn->GetOne("select count(*) from metadata where meta_name='SalaryList' ");
                 if(intval($w)==0){
                      $conn->Execute("INSERT INTO metadata (meta_type, description, meta_name, menugroup, disabled) VALUES( 3, 'Зарплата', 'SalaryList', 'Каса та платежі', 0) ");
                 }
              
               
       
                 $w=  $conn->Execute("SHOW INDEXES FROM   documents ");
                           
                 foreach($w as $e){
                     if($e['Key_name']=='unuqnumber'){
                          $conn->Execute("ALTER TABLE documents DROP INDEX `unuqnumber` ");
                     }             
      
                 }
              
                       
            } catch(\Throwable $ee) {
         
                $logger->error($ee->getMessage());
               
            }           
           
        }
        
        
        $migration12 = \App\Helper::getKeyVal('migration12');  
        if($migration12 != "done" && version_compare($vdb,'6.12.0')>=0) {
            Helper::log("Міграція 12");
         
            \App\Helper::setKeyVal('migration12', "done");           
         
        
            try {
          
              foreach( \App\Entity\PromoCode::find("" ) as $p) {
                  $p->enddate = $p->dateto ; 
                  $p->save();
              }   
              foreach( \App\Entity\Equipment::find("" ) as $e) {
                  $e->invnumber = $e->code ; 
                  $e->pa_id = $e->pa_id_old ; 
                  $e->emp_id = $e->emp_id_old ; 
                  $e->invnumber = $e->code ; 
               
                  $e->save();
              }   
                     
                       
            } catch(\Throwable $ee) {
         
                $logger->error($ee->getMessage());
               
            }  
        }
         
            
        $migration6180 = \App\Helper::getKeyVal('migration6180'); 
        if($migration6180 != "done"  ) {
            Helper::log("Міграція 6180");
         
            \App\Helper::setKeyVal('migration6180', "done");           
        
            try {
       
                 $w=  $conn->Execute("SHOW INDEXES FROM   documents ");
                 $is=false;          
                 foreach($w as $e){
                     if($e['Key_name']=='parent_id'){
                          $is=true;      
                     }             
                 }
                 if($is==false) {
                     $conn->Execute("ALTER TABLE documents ADD INDEX parent_id (parent_id) ");                     
                 }

            } catch(\Throwable $ee) {
                $logger->error($ee->getMessage());
            }           
           
        }   
    
        $migration811 = \App\Helper::getKeyVal('migration811'); 
        if($migration811 != "done"  ) {
            Helper::log("Міграція 811");
         
            \App\Helper::setKeyVal('migration811', "done");           
        
            try {
         
              $conn->Execute("ALTER TABLE iostate ADD iodate DATE DEFAULT NULL");                     
              $conn->Execute("DROP VIEW iostate_view ");   
              $sql="CREATE VIEW iostate_view
                    AS
                    SELECT
                      s.id AS id,
                      s.document_id AS document_id,
                      s.iotype AS iotype,
                      s.amount AS amount,
                      coalesce(s.iodate, d.document_date) AS document_date,
                      d.branch_id AS branch_id
                    FROM (iostate s
                      JOIN documents d
                        ON ((s.document_id = d.document_id)))";                  
          
              $conn->Execute($sql);   

            } catch(\Throwable $ee) {
                $logger->error($ee->getMessage());
            }           
           
        }   
      
      
        $migration812 = \App\Helper::getKeyVal('migration812'); 
        if($migration812 != "done"  ) {
            Helper::log("Міграція 812");
         
            \App\Helper::setKeyVal('migration812', "done");           
        
            try {
       
                 $w=  $conn->Execute("SHOW CREATE  TABLE documents");
                           
                 foreach($w as $e){
                     if( strpos($e['Create Table'],'documents_ibfk_1') >0 ){
                         $conn->Execute("ALTER TABLE documents DROP FOREIGN KEY documents_ibfk_1 ");                     
                     }             
                 }
                  

            } catch(\Throwable $ee) {
                $logger->error($ee->getMessage());
            }           
           
        }        
  
        $migration821 = \App\Helper::getKeyVal('migration821'); 
        if($migration821 != "done"  )    {
            Helper::log("Міграція  8.2.1");
            $conn->BeginTrans();
            try {
                $conn->Execute("update options set optvalue ='8.2.0' where optname='version'  and optvalue='8.1.0'");
      
                \App\Helper::setKeyVal('migration821', "done");
                $conn->CommitTrans();

            } catch(\Throwable $ee) {
                
                $conn->RollbackTrans();
                System::setErrorMsg($ee->getMessage());
                $logger->error($ee->getMessage());
                return;
            }


        }
      
        $migration822 = \App\Helper::getKeyVal('migration822'); 
        if($migration822 != "done"  )    {
            Helper::log("Міграція  8.2.2");
            $conn->BeginTrans();
            try {
                $conn->Execute("update metadata set disabled =1  where meta_name='StockList'  ");
      
                \App\Helper::setKeyVal('migration822', "done");
                $conn->CommitTrans();

            } catch(\Throwable $ee) {
                
                $conn->RollbackTrans();
                System::setErrorMsg($ee->getMessage());
                $logger->error($ee->getMessage());
                return;
            }


        }
  
  
        $migration828 = \App\Helper::getKeyVal('migration828'); 
        if($migration828 != "done"  ) {
            Helper::log("Міграція 828");
         
            \App\Helper::setKeyVal('migration828', "done");           
        
            try {
       
                 $w=  $conn->Execute("SHOW INDEXES FROM   documents ");
                 $is=false;          
                 foreach($w as $e){
                     if($e['Key_name']=='meta_id'){
                          $is=true;      
                     }             
                 }
                 if($is==false) {
                     $conn->Execute("ALTER TABLE documents ADD INDEX meta_id (meta_id) ");                     
                 }
        
  
            } catch(\Throwable $ee) {
                $logger->error($ee->getMessage());
            }           
           
        }   
  
  
        $migration8212 = \App\Helper::getKeyVal('migration8212'); 
        if($migration8212 != "done"  ) {
            Helper::log("Міграція 8212");
         
            \App\Helper::setKeyVal('migration8212', "done");           
        
            try {
 
                $conn->Execute("UPDATE metadata  set menugroup ='Продажі',description='Доставки', disabled = 0  where meta_name = 'DeliveryList' ");                     
                $conn->Execute("UPDATE metadata  set menugroup ='Продажі', description='Звіт по кафе'  where meta_name = 'OutFood' ");                     
                $conn->Execute("UPDATE metadata  set menugroup ='Продажі'   where meta_name = 'OrderFood' ");                     
             
                $conn->Execute("DROP  VIEW acc_entry_view  ");                     
                $conn->Execute("CREATE VIEW acc_entry_view
                                 AS
                                SELECT
                                  e.id AS id,
                                 
                                  e.accdt AS accdt,
                                  e.accct AS accct,
                                  e.amount AS amount,
                                  case when e.createdon  is NULL  then d.document_date else e.createdon  end      AS createdon,
                                    
                                  d.notes AS notes,
                                  e.document_id AS document_id,
                                  d.branch_id AS branch_id,
                                  e.tagdt AS tagdt,
                                  e.tagct AS tagct,
                                   
                                  d.document_number AS document_number
                                FROM  acc_entry e
                                  JOIN documents d
                                    ON  d.document_id = e.document_id 
                                     ");                      
    
  
    
            } catch(\Throwable $ee) {
                $logger->error($ee->getMessage());
            }           
           
        }   
  
  
  
  
    }


}
