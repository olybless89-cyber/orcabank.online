<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Settings;
use App\Models\SettingsCont;
use Illuminate\Support\Facades\Storage;

class AppSettingsController extends Controller
{

    // Return view
    public function appsettingshow()
    {
        $live_timezones = timezone_identifiers_list();
        include 'currencies.php';
        return view('admin.Settings.AppSettings.show', [
            'title' => 'Website information settings',
            'timezones' => $live_timezones,
            'currencies' => $currencies,
            'timezone' => config('app.timezone'),
            'settings' => Settings::where('id', '=', '1')->first(),
        ]);
    }

    // for front end content management
    function RandomStringGenerator($n)
    {
        $generated_string = "";
        $domain = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890";
        $len = strlen($domain);
        for ($i = 0; $i < $n; $i++) {
            $index = rand(0, $len - 1);
            $generated_string = $generated_string . $domain[$index];
        }
        // Return the random generated string 
        return $generated_string;
    }

    // updatertransfercodes
    public function updatertransfercodes(Request $request){
        Settings::where('id', '1')
            ->update([
                'code1'=> $request->code1,
                'code2'=> $request->code2,
                'code3'=> $request->code3,
                'code4'=> $request->code4,
                'code5'=> $request->code5,
                'code1status' => $request->code1status,
                'code2status' => $request->code2status,
                'code3status' => $request->code3status,
                'code4status' => $request->code4status,
                'code5status' => $request->code5status,
                'code1message'=> $request->code1message,
                'code2message'=> $request->code2message,
                'code3message'=> $request->code3message,
                'code4message'=> $request->code4message,
                'code5message'=> $request->code5message,
                'code1cost' => $request->code1cost,
                'code2cost' => $request->code2cost,
                'code3cost' => $request->code3cost,
                'code4cost' => $request->code4cost,
                'code5cost' => $request->code5cost,
                'tax_code' => $request->tax_code,
                'tax_code_status' => $request->tax_code_status,
                'tax_code_message' => $request->tax_code_message,
                'tax_code_cost' => $request->tax_code_cost,
                'otp'=>$request->otp,
            ]);

            return redirect()->back()->with('success', 'Settings Saved successfully');
    }
    // update wensite information
    public function updatewebinfo(Request $request)
    {
        $this->validate($request, [
            'logo' => 'mimes:jpg,jpeg,png|max:500|image',
            'favicon' => 'mimes:jpg,jpeg,png,ico|max:500',
        ]);

        $settings = Settings::where('id', '=', '1')->first();

        if ($request->hasfile('logo')) {
            $file = $request->file('logo');
            Storage::disk('public')->delete($settings->logo);
            $path = $file->store('photos', 'public');
        } else {
            $path  = $settings->logo;
        }

        if ($request->hasfile('favicon')) {
            $favfile = $request->file('favicon');
            Storage::disk('public')->delete($settings->favicon);
            $pathfav = $favfile->store('photos', 'public');
        } else {
            $pathfav = $settings->favicon;
        }
        
        Settings::where('id', '1')
            ->update([
                'newupdate' => $request['update'],
                'site_name' => $request['site_name'],
                'description' => $request['description'],
                'keywords' => $request['keywords'],
                'timezone' => $request['timezone'],
                'site_title' => $request['site_title'],
                'install_type' => $request['install_type'],
                'logo' => $path,
                'merchant_key' => $request->merchant_key,
                'favicon' => $pathfav,
                'tawk_to' => strip_tags($request['tawk_to']),
                'site_address' => $request['site_address'],
                'welcome_message' => $request->welcome_message,
                'whatsapp'=> $request->whatsapp,
                'tido'=> $request->tido,
                'address'=> $request->address,
                'sms'=> $request->sms,
                
            ]);

        $moreset = SettingsCont::find(1);
        $moreset->purchase_code = $request->purchase_code;
        $moreset->save();

        return redirect()->back()->with('success', 'Settings Saved successfully');
    }



    public function updatepreference(Request $request)
    {
        $fields = [
            'contact_email' => 'contact_email',
            'currency' => 'currency',
            's_currency' => 's_currency',
            'weekend_trade' => 'weekend_trade',
            'location' => 'location',
            'trade_mode' => 'trade_mode',
            'enable_verification' => 'enail_verify',
            'google_translate' => 'googlet',
            'enable_kyc' => 'enable_kyc',
            'enable_kyc_registration' => 'enable_kyc_registration',
            'captcha' => 'captcha',
            'enable_with' => 'withdraw',
            'enable_social_login' => 'social',
            'enable_annoc' => 'annouc',
            'redirect_url' => 'redirect_url',
            'should_cancel_plan' => 'should_cancel_plan',
        ];

        // Only touch columns this form actually submits. It omits several settings,
        // and writing them back as null wiped them on every save.
        $data = [];
        foreach ($fields as $column => $input) {
            if ($request->has($input)) {
                $data[$column] = $request->input($input);
            }
        }

        if ($request->has('return_capital')) {
            $data['return_capital'] = $request->input('return_capital') == 'true';
        }

        Settings::where('id', 1)->update($data);

        return response()->json(['status' => 200, 'success' => 'Settings Saved successfully']);
    }

    // Update email preference
    public function updateemail(Request $request)
    {
        Settings::where('id', ' 1')
            ->update([
                'mail_server' => $request['server'],
                'emailfrom' => $request['emailfrom'],
                'emailfromname' => $request['emailfromname'],
                'smtp_host' => $request['smtp_host'],
                'smtp_port' => $request['smtp_port'],
                'smtp_encrypt' => $request['smtp_encrypt'],
                'smtp_user' => $request['smtp_user'],
                'smtp_password' => $request['smtp_password'],
                'google_id' => $request['google_id'],
                'google_secret' => $request['google_secret'],
                'google_redirect' => $request['google_redirect'],
                'capt_secret' => $request['capt_secret'],
                'capt_sitekey' => $request['capt_sitekey'],
            ]);
        return response()->json(['status' => 200, 'success' => 'Settings Saved successfully']);
        //return redirect()->back()->with('message', 'Action Sucessful');
    }
}