<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{Order,Product};
use App\Models\Setting;
use App\Support\DeliveryRates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class OrderController extends Controller {
 public function store(Request $request){
  $data=$request->validate([
   'customer_name'=>['required','string','min:2','max:120'], 'email'=>['nullable','email','max:190'],
   'phone'=>['required','string','min:7','max:30'], 'address'=>['required','string','min:5','max:1000'],
   'city'=>['required','string','max:100'], 'payment_method'=>['required',Rule::in(['cod','bank_transfer'])],
   'customer_note'=>['nullable','string','max:1000'], 'items'=>['required','array','min:1','max:30'],
   'items.*.product_id'=>['required','integer','distinct','exists:products,external_id'], 'items.*.quantity'=>['required','integer','min:1','max:20'],
   'utm_source'=>['nullable','string','max:255'], 'utm_medium'=>['nullable','string','max:255'],
   'utm_campaign'=>['nullable','string','max:255'], 'utm_term'=>['nullable','string','max:255'],
   'utm_content'=>['nullable','string','max:255'], 'referral_code'=>['nullable','string','max:255'],
   'referrer'=>['nullable','string','max:255'], 'landing_page'=>['nullable','string','max:2048'],
  ]);
  $order=DB::transaction(function() use($data){
   $ids=collect($data['items'])->pluck('product_id');
   $products=Product::whereIn('external_id',$ids)->where('is_active',true)->get()->keyBy('external_id');
   if($products->count()!==$ids->count()) abort(422,'One or more products are unavailable.');
   $lines=[]; $subtotal=0;
   foreach($data['items'] as $item){ $p=$products[$item['product_id']]; $unitPrice=(int) round($p->display_price*100); $line=$unitPrice*$item['quantity']; $subtotal+=$line; $lines[]=['product_id'=>$p->id,'product_name'=>$p->name,'unit_price_paisa'=>$unitPrice,'quantity'=>$item['quantity'],'line_total_paisa'=>$line]; }
   $freeShippingThreshold=max(0,(int) Setting::get('free_shipping_threshold',10000))*100;
   $shipping=$subtotal>0&&$subtotal<$freeShippingThreshold?DeliveryRates::feeForCity($data['city'])*100:0;
   $total=$subtotal+$shipping;
   $o=Order::create(['order_number'=>'GC-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),'customer_name'=>$data['customer_name'],'email'=>$data['email']??null,'phone'=>$data['phone'],'address'=>$data['address'],'city'=>$data['city'],'payment_method'=>$data['payment_method'],'total'=>round($total/100,2),'subtotal_paisa'=>$subtotal,'shipping_paisa'=>$shipping,'status'=>'pending','customer_note'=>$data['customer_note']??null,'utm_source'=>$data['utm_source']??null,'utm_medium'=>$data['utm_medium']??null,'utm_campaign'=>$data['utm_campaign']??null,'utm_term'=>$data['utm_term']??null,'utm_content'=>$data['utm_content']??null,'referral_code'=>$data['referral_code']??null,'referrer'=>$data['referrer']??null,'landing_page'=>$data['landing_page']??null]);
   $o->items()->createMany($lines); return $o;
  });
  return response()->json(['message'=>'Order received','order_number'=>$order->order_number,'subtotal'=>round($order->subtotal_paisa/100,2),'shipping'=>round($order->shipping_paisa/100,2),'total'=>(float)$order->total,'status'=>$order->status],201);
 }
}
