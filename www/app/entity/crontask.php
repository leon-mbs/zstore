<?php

namespace App\Entity;

use App\Helper as H;
use App\System;
use App\Entity\Notify;

/**
 * Класс-сущность   задача  в  очереди  планироващика
 *
 * @table=crontask
 * @keyfield=id
 */

class CronTask extends \ZCL\DB\Entity
{
    public const MIN_INTERVAL=300 ;
    public const TYPE_EMAIL='email' ;
    public const TYPE_SUBSEMAIL='subsemail' ;
    public const TYPE_EVENTCUST='eventcust' ;
    public const TYPE_AUTOSHIFT='autoshift' ;
   
    public const STATE_NEW=0 ;
    public const STATE_REPEAT=1 ;
    public const STATE_DONE=2 ;
    public const STATE_FAIL=3 ;
     
    protected function init() {

        $this->id = 0;
        $this->created = time();
        $this->starton = time();
        $this->tasktype = "";

    }


    protected function afterLoad() {

        $this->created = strtotime($this->created);
        $this->starton = strtotime($this->starton);


        parent::afterLoad();
    }

    public static function do(): void {
        global $logger;

        if(!System::useCron()) {
            return;
        }
        
 
        $options = System::getOptions('common');
        $modules = System::getOptions('modules');
       
      
               
        $last = intval( \App\Helper::getKeyVal('lastcron') );
        if((time()-$last) < self::MIN_INTERVAL) { //не  чаще  раза в пять минут
            return;
        }
        $start = \App\Helper::getKeyVal('lastcron')  ?? 0 ;
        $stop = \App\Helper::getKeyVal('stopcron')  ?? '' ;
        if($start >0 &&  $stop=== 'false') { //уже  запущен
            return;
        }
        \App\Helper::setKeyVal('lastcron', time()) ;
        \App\Helper::setKeyVal('stopcron', 'false') ;
     
        $conn = \ZDB\DB::getConnect()  ;
        $conn->Execute("delete from crontask where starton < ADDDATE( now(), INTERVAL -3 day)");
      
        try {
          
            //задачи    при  каждом  вызове

            self::doQueue();

            //задачи  раз  в  час
            $last =  intval(\App\Helper::getKeyVal('lastcronh'));
            if((time() - $last) > 3600) {
                \App\Helper::setKeyVal('lastcronh', time()) ;

            }
       
            //задачи в  конце дня
            $last =   \App\Helper::getKeyVal('lastcronhed');
            $endday = strtotime( date('Y-m-d 23:00') );
            if($last !==  date('Ymd') && time() > $endday  ) {
                \App\Helper::setKeyVal('lastcronhed',date('Ymd')) ;
                \App\Entity\Subscribe::onEndDay();
            }

            //задачи  раз  в  сутки
            $last =  intval(\App\Helper::getKeyVal('lastcrond'));
            if(date('Y-m-d') != date('Y-m-d', $last)) {
                \App\Helper::setKeyVal('lastcrond', time()) ;

                self::doXampp( ) ;
           
                if($modules['shop'] == 1) {
                    \App\Modules\Shop\Helper::updateSiteMap()  ;
                    \App\Modules\Shop\Helper::updateGM()  ;
                }
                
            }
            
            //задачи  раз  в месяц
            $last =  intval(\App\Helper::getKeyVal('lastcronm'));
            if(date('m') != date('m', $last)) {
                \App\Helper::setKeyVal('lastcronm', time()) ;
               
                \App\Helper::cleanDB() ;
            
                
            }

            
        } catch(\Throwable $ee) {
            $msg = $ee->getMessage();
            $logger->error($msg);

            foreach(\App\Entity\User::find("rolename='admins' ") as $u) {
                $n = new \App\Entity\Notify() ;
                $n->user_id = $u->user_id;
                $n->message = $msg;
                $n->sender_id = \App\Entity\Notify::CRONTAB   ;


                $n->save()  ;

            }

        }
        finally {
           
            \App\Helper::setKeyVal('stopcron', 'true') ;
        }
   


    }

    public static function doQueue($task_id=0) {
        global $logger;
     
        $ret="";
        $conn=\ZDB\DB::getConnect() ;

        $where ="coalesce(state,0) < 2 and  starton <= NOW() "  ;
        if($task_id >0 ) {
            $where = " id = ". $task_id    ;        
        }
        
        $queue = CronTask::findYield($where , "id asc" ) ;
        foreach($queue as $task) {
            try {
                $done = false;
                if($task->tasktype==self::TYPE_SUBSEMAIL || $task->tasktype==self::TYPE_EMAIL) {
                    $msg =unserialize($task->taskdata);

                    $ret = \App\Comm::_sendEmail($msg['email'], $msg['text'], $msg['subject'], $msg['document_id'] > 0 ? \App\Entity\Doc\Document::load($msg['document_id']) : null);
                    if(strlen($ret)==0) {
                        $done = true;
                    }

                }

                if($task->tasktype==self::TYPE_EVENTCUST) {
                    $data =unserialize($task->taskdata);
                    $text = $data['text']  ;
                    $user = \App\Entity\User::load( (int) $data['user_id']);

                    if(strlen($user->chat_id) >0) {
                        $ret= \App\Comm::sendBot($user->chat_id, $text) ;
                    } elseif(strlen($user->email) >0  ) {
                        $ret= \App\Comm::_sendEmail($user->email, $text, "ZStore  notify") ;
                    }
                    if(strlen($ret ??'')==0) {
                        $done = true;
                    }

                }
             
                if($task->tasktype==self::TYPE_AUTOSHIFT) {
                    $msg = unserialize($task->taskdata);

                    $b=false;  
                    try {
                        if($msg['type']=='ppro') {
                           $b=  \App\Modules\PPO\PPOHelper::autoshift($msg['pos_id'])  ;
                        }
                        if($msg['type']=='cb') {
                           $b=  \App\Modules\CB\CheckBox::autoshift($msg['pos_id']) ;
                        }
                        if($msg['type']=='vk') {
                           $b=  \App\Modules\VK\VK::autoshift($msg['pos_id']) ;
                        }       
                    } catch(\Throwable  $e) {
                        $msg = $e->getMessage();
                        $logger->error($msg);
                        
                        
                    }              
                    if(!$b) {
                        $admin = \App\Entity\User::getByLogin('admin');

                        $n = new  Notify();
                        $n->user_id =  $admin->user_id;
                        $n->sender_id =  Notify::SYSTEM;

                        $n->message = "Помилка  автоматичного закриття зміни ".$msg['type'];
                        $n->save();          
                    }
                    
                    $done = true;
                }


                if($done) {
//                   CronTask::delete($task->id) ;
                   $task->state=self::STATE_DONE; 
                   $task->save() ;
                }  
                
                 
                 
            } catch(\Throwable  $e) {
                $msg = $e->getMessage();
                $logger->error($msg);
                if($task->state==self::STATE_REPEAT) {
                   $task->state=self::STATE_FAIL;  
                }
                if($task->state==self::STATE_NEW) {
                   $task->state=self::STATE_REPEAT;    
                   $task->starton +=  (3600) ; //откладываем на повтор                  
                }
                
                $task->save() ; 
                
            }    
             
        }
         
    }
 
    public static function getTypes() {
        $ret=[];
        $ret[self::TYPE_EMAIL]  = 'E-mail    ';
        $ret[self::TYPE_SUBSEMAIL]  = 'E-mail по  підписці  ';
        $ret[self::TYPE_EVENTCUST]  = 'Подія з контрагентом ';
        $ret[self::TYPE_AUTOSHIFT]  = 'Автозакриття зміни ПРРО';
            
            
        return $ret;
    }

    //для xampp
    public static function doXampp( ) {
        
        $root =_ROOT;
     //   $root ="c:/xampp/htdocs";
        $pos = strpos($root,'xampp');
        if($pos>0) {
           $root = substr($root,0,$pos+5)  ;
           $cmd = $root."/mysql/bin/mysqldump.exe -uroot -proot   --skip-comments  zstore > {$root}/mysql/data/zstore.sql";
           try {
              system($cmd);    
           } catch(\Exception $ee) {
                
           }
        }
   }
    
}
