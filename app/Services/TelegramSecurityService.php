<?php
namespace App\Services;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class TelegramSecurityService {
 public function sendOtp(User $user,Site $site,string $purpose='dang nhap'): string {
  $this->configured($site);
  if(blank($user->telegram_chat_id)) throw new RuntimeException('Tai khoan chua lien ket Telegram.');
  $code=(string)random_int(100000,999999);
  $this->send($site,$user->telegram_chat_id,"Ma xac thuc {$purpose}: <code>{$code}</code>. Ma co hieu luc trong 5 phut.");
  return $code;
 }
 public function handleWebhook(Site $site,array $update): void {
  $m=$update['message']??[]; $text=trim((string)($m['text']??'')); $chat=$m['chat']['id']??null;
  if(!$chat||!preg_match('/^\/start\s+link_([A-Za-z0-9]{48})$/',$text,$x)) return;
  $user=User::withoutGlobalScopes()->where('site_id',$site->id)->where('telegram_link_token',hash('sha256',$x[1]))->where('telegram_link_expires_at','>',now())->first();
  if(!$user){$this->send($site,(string)$chat,'Lien ket khong hop le hoac da het han.');return;}
  $user->forceFill(['telegram_chat_id'=>(string)$chat,'telegram_username'=>$m['from']['username']??null,'telegram_link_token'=>null,'telegram_link_expires_at'=>null])->save();
  $this->send($site,(string)$chat,'Da lien ket Telegram voi tai khoan '.$user->username.'.');
 }
 public function createLink(User $user, Site $site): array {
  $this->configured($site); $token=Str::random(48);
  $user->forceFill(['telegram_link_token'=>hash('sha256',$token),'telegram_link_expires_at'=>now()->addMinutes(15)])->save();
  $secret=$this->webhookSecret($site); $bot=Http::timeout(10)->post($this->api($site,'getMe'))->throw()->json('result');
  if(blank($bot['username']??null)) throw new RuntimeException('Khong the xac dinh bot Telegram.');
  Http::timeout(10)->post($this->api($site,'setWebhook'),['url'=>url("/webhook/telegram/{$site->id}/{$secret}"),'secret_token'=>$secret])->throw();
  return ['url'=>'https://t.me/'.$bot['username'].'?start=link_'.$token];
 }
 public function webhookSecret(Site $site): string { return substr(hash_hmac('sha256',(string)$site->id,(string)$site->telegram_bot_token),0,48); }
 private function api(Site $site,string $method): string { return "https://api.telegram.org/bot{$site->telegram_bot_token}/{$method}"; }
 private function configured(Site $site): void { if(!$site->telegram_enabled||blank($site->telegram_bot_token)) throw new RuntimeException('Bot Telegram chua duoc cau hinh.'); }
 private function send(Site $site,string $chat,string $text): void { Http::timeout(10)->post($this->api($site,'sendMessage'),['chat_id'=>$chat,'text'=>$text,'parse_mode'=>'HTML'])->throw(); }
}

