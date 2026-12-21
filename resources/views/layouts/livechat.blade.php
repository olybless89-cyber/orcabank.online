{{-- Add your livechat, telegram code here  --}}

{{--Start whatsapp code --}}

@if($settings->whatsapp)
<script type="text/javascript">
    (function () {
        var options = {
            whatsapp: "{{$settings->whatsapp}}", // WhatsApp number
            call_to_action: "Message us", // Call to action
            position: "left", // Position may be 'right' or 'left'
            pre_filled_message: "Hello I am", // WhatsApp pre-filled message
        };
        var proto = document.location.protocol, host = "getbutton.io", url = proto + "//static." + host;
        var s = document.createElement('script'); s.type = 'text/javascript'; s.async = true; s.src = url + '/widget-send-button/js/init.js';
        s.onload = function () { WhWidgetSendButton.init(host, proto, options); };
        var x = document.getElementsByTagName('script')[0]; x.parentNode.insertBefore(s, x);
    })();
</script>
@endif

{{-- End whatsap code  --}}


{{-- Paste Your  Live chart code  From Down Here --}}

{{-- Smartsupp keeps the visitor conversation in localStorage/cookies, so on a shared
     device the next visitor could resume the previous customer's chat. The account
     marker below wipes that state whenever the signed-in account changes (logout,
     different user on the same browser) and tags the chat with the current customer. --}}
@if(config('services.smartsupp.key'))
<!-- Smartsupp Live Chat script -->
<script type="text/javascript">
var _smartsupp = _smartsupp || {};
_smartsupp.key = '{{ config('services.smartsupp.key') }}';
window.smartsupp||(function(d) {
  var s,c,o=smartsupp=function(){ o._.push(arguments)};o._=[];
  s=d.getElementsByTagName('script')[0];c=d.createElement('script');
  c.type='text/javascript';c.charset='utf-8';c.async=true;
  c.src='https://www.smartsuppchat.com/loader.js?';s.parentNode.insertBefore(c,s);
})(document);
</script>
@endif

<script type="text/javascript">
(function () {
    var MARKER = 'orca_chat_account';
    var current = @json(auth()->check() ? (string) auth()->id() : null);

    var forget = function () {
        try { if (window.smartsupp) { smartsupp('chat:close'); } } catch (e) {}
        try {
            [window.localStorage, window.sessionStorage].forEach(function (store) {
                if (!store) return;
                for (var i = store.length - 1; i >= 0; i--) {
                    var key = store.key(i);
                    if (key && key.toLowerCase().indexOf('smartsupp') !== -1) store.removeItem(key);
                }
            });
        } catch (e) {}
        try {
            document.cookie.split(';').forEach(function (pair) {
                var name = pair.split('=')[0].trim();
                if (!name || name.toLowerCase().indexOf('smartsupp') === -1) return;
                document.cookie = name + '=; Max-Age=0; path=/';
            });
        } catch (e) {}
        try { localStorage.removeItem(MARKER); } catch (e) {}
    };

    var stored = null;
    try { stored = localStorage.getItem(MARKER); } catch (e) {}

    if (stored !== current) {
        forget();
        if (current) { try { localStorage.setItem(MARKER, current); } catch (e) {} }
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        var action = (form && form.getAttribute) ? (form.getAttribute('action') || '') : '';
        if (action.toLowerCase().indexOf('logout') !== -1) forget();
    }, true);

    if (current && window.smartsupp) {
        smartsupp('name', @json(auth()->user()->name));
        smartsupp('email', @json(auth()->user()->email));
    }
})();
</script>
@if(config('services.smartsupp.key'))
<noscript>Powered by <a href="https://www.smartsupp.com" target="_blank">Smartsupp</a></noscript>
@endif

{{-- End livechat code  --}}




