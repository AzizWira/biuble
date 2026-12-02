<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\{Doku, PaymentSettings, Store, Wallet};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Cache, DB, Http};
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function gateway(): void
    {
        config(['doku.enabled'=>true,'doku.production'=>true,'doku.client_id'=>'test','doku.secret'=>'secret']);
        Http::preventStrayRequests();
    }

    public function test_owner_can_set_channel_specific_fees_and_disabled_channels_are_rejected(): void
    {
        $this->gateway();
        $owner=User::factory()->create(['role'=>'owner']);
        $settings=PaymentSettings::all();
        foreach($settings as &$row) $row['enabled']=false;
        unset($row);
        $settings['QRIS']=['enabled'=>true,'checkout_type'=>'percent','checkout_value'=>'5','topup_type'=>'percent','topup_value'=>'0.70'];
        $settings['ONLINE_TO_OFFLINE_INDOMARET']=['enabled'=>true,'checkout_type'=>'fixed','checkout_value'=>'2500','topup_type'=>'fixed','topup_value'=>'1500'];
        $data=['channels'=>$settings,'withdraw_fee'=>1000,'transfer_instructions'=>'Bank toko'];
        $this->actingAs($owner)->withSession(['owner_verified_at'=>now()->timestamp])->post(route('staff.settings'),$data)->assertSessionHasNoErrors();
        $this->assertSame(25000,Store::fee(500000,'checkout','QRIS'));
        $this->assertSame(3500,Store::fee(500000,'topup','QRIS'));
        $this->assertSame(2500,Store::fee(500000,'checkout','ONLINE_TO_OFFLINE_INDOMARET'));
        $this->assertSame(0,Store::fee(500000,'checkout','wallet'));
        $this->assertSame(['QRIS','ONLINE_TO_OFFLINE_INDOMARET'],array_keys(app(Doku::class)->channels()));
        $buyer=User::factory()->create(['approval'=>'approved']);
        $this->actingAs($buyer)->post(route('topup'),['amount'=>10000,'method'=>'EMONEY_DANA','token'=>(string)Str::uuid(),'expected_total'=>10000])->assertSessionHasErrors('method');
        $this->actingAs(User::factory()->create(['role'=>'admin']))->post(route('staff.settings'),$data)->assertForbidden();
        $data['channels']['QRIS']['checkout_value']=101;
        $this->actingAs($owner)->withSession(['owner_verified_at'=>now()->timestamp])->post(route('staff.settings'),$data)->assertSessionHasErrors('store');
        $this->assertSame(25000,Store::fee(500000,'checkout','QRIS'));
    }

    public function test_staff_sync_updates_reseller_payment_without_manual_button_and_reseller_cannot_sync_others(): void
    {
        $this->gateway();
        $buyer=User::factory()->create(['approval'=>'approved']);
        $other=User::factory()->create(['approval'=>'approved']);
        $owner=User::factory()->create(['role'=>'owner']);
        $admin=User::factory()->create(['role'=>'admin']);
        $topup=app(Wallet::class)->topup($buyer,['amount'=>10000,'method'=>'QRIS'],(string)Str::uuid(),null);
        $topup->payment()->update(['url'=>'https://pay.doku.com/test']);
        Http::fake(['api.doku.com/orders/v1/status/*'=>Http::response(['order'=>['invoice_number'=>$topup->reference,'amount'=>10000],'transaction'=>['status'=>'SUCCESS']])]);
        $this->actingAs($other)->postJson(route('payments.sync'))->assertOk();
        Http::assertNothingSent();
        $beforeOwner=Store::updates($owner->id);$beforeAdmin=Store::updates($admin->id);
        $this->actingAs($owner)->postJson(route('payments.sync'))->assertOk();
        $this->assertSame('paid',$topup->fresh()->status);
        $this->assertSame(10000,Store::balances($buyer->id)['topup']);
        $this->assertNotSame($beforeOwner,Store::updates($owner->id));
        $this->assertNotSame($beforeAdmin,Store::updates($admin->id));
        $this->postJson(route('payments.sync'))->assertOk();
        Http::assertSentCount(1);
        $this->assertSame(1,DB::table('wallet_entries')->count());
    }

    public function test_checkout_link_includes_exact_channel_and_notification_endpoint(): void
    {
        $this->gateway();
        $buyer=User::factory()->create(['approval'=>'approved']);
        $topup=app(Wallet::class)->topup($buyer,['amount'=>10000,'method'=>'QRIS'],(string)Str::uuid(),null);
        Http::fake(['api.doku.com/checkout/v1/payment'=>Http::response(['response'=>['payment'=>['url'=>'https://pay.doku.com/test']]])]);
        app(Doku::class)->link($topup->payment);
        Http::assertSent(fn($request)=>$request['payment']['payment_method_types']===['QRIS'] && $request['additional_info']['override_notification_url']===route('doku.notification') && $request['order']['disable_retry_payment']===true);
    }
}
