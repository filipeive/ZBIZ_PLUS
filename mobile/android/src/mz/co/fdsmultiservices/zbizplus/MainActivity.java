package mz.co.fdsmultiservices.zbizplus;

import android.app.Activity;
import android.content.Intent;
import android.content.SharedPreferences;
import android.net.Uri;
import android.os.Bundle;
import android.view.KeyEvent;
import android.webkit.CookieManager;
import android.webkit.JavascriptInterface;
import android.webkit.PermissionRequest;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;

public class MainActivity extends Activity {
    private static final String DEFAULT_APP_URL = "__APP_URL__";
    private static final String PREFS_NAME = "zbiz_prefs";
    private static final String KEY_SERVER_URL = "server_url";
    private static final int FILE_CHOOSER = 1001;

    private WebView webView;
    private ValueCallback<Uri[]> fileCallback;

    String getServerUrl() {
        SharedPreferences prefs = getSharedPreferences(PREFS_NAME, MODE_PRIVATE);
        String saved = prefs.getString(KEY_SERVER_URL, "");
        if (saved != null && !saved.trim().isEmpty()) {
            return saved.trim();
        }
        return DEFAULT_APP_URL;
    }

    void saveAndLoadServerUrl(final String cleanUrl) {
        getSharedPreferences(PREFS_NAME, MODE_PRIVATE)
            .edit()
            .putString(KEY_SERVER_URL, cleanUrl)
            .apply();
        runOnUiThread(new Runnable() {
            @Override
            public void run() {
                if (webView != null) {
                    webView.loadUrl(cleanUrl);
                }
            }
        });
    }

    public static final class ZBIZConfigBridge {
        private final MainActivity activity;

        public ZBIZConfigBridge(MainActivity activity) {
            this.activity = activity;
        }

        @JavascriptInterface
        public String getServerUrl() {
            return activity.getServerUrl();
        }

        @JavascriptInterface
        public boolean setServerUrl(final String rawUrl) {
            if (rawUrl == null) return false;
            final String clean = rawUrl.trim();
            if (!clean.startsWith("http://") && !clean.startsWith("https://")) {
                return false;
            }
            activity.saveAndLoadServerUrl(clean);
            return true;
        }
    }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        webView = new WebView(this);
        setContentView(webView);

        CookieManager cookieManager = CookieManager.getInstance();
        cookieManager.setAcceptCookie(true);
        cookieManager.setAcceptThirdPartyCookies(webView, true);

        WebSettings s = webView.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setDatabaseEnabled(true);
        s.setLoadWithOverviewMode(true);
        s.setUseWideViewPort(true);
        s.setMediaPlaybackRequiresUserGesture(false);
        s.setUserAgentString(s.getUserAgentString() + " ZBIZPlusAndroid/1.0.22");

        webView.addJavascriptInterface(new ZBIZConfigBridge(this), "ZBIZConfig");

        webView.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                Uri uri = request.getUrl();
                String currentUrl = getServerUrl();
                String currentHost = Uri.parse(currentUrl).getHost();
                if (currentHost != null && currentHost.equals(uri.getHost())) {
                    return false;
                }
                try {
                    startActivity(new Intent(Intent.ACTION_VIEW, uri));
                } catch (Exception ignored) {
                }
                return true;
            }

            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                if (request.isForMainFrame()) {
                    String html = "<!DOCTYPE html><html lang='pt'><head><meta charset='UTF-8'>"
                        + "<meta name='viewport' content='width=device-width,initial-scale=1.0'>"
                        + "<style>"
                        + "body{background:#020617;color:#f8fafc;font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;box-sizing:border-box}"
                        + ".card{background:#0f172a;border:1px solid #1e293b;border-radius:20px;padding:28px 22px;width:100%;max-width:420px;text-align:center}"
                        + "h2{margin:8px 0 6px;font-size:20px}p{color:#94a3b8;font-size:14px;line-height:1.4;margin:0 0 18px}"
                        + "button{background:#059669;color:#fff;border:0;padding:12px 20px;border-radius:12px;font-weight:bold;font-size:14px;width:100%;cursor:pointer}"
                        + ".cfg{margin-top:20px;padding-top:16px;border-top:1px solid #1e293b;text-align:left}"
                        + "label{display:block;font-size:12px;color:#94a3b8;margin-bottom:6px}"
                        + "input{width:100%;box-sizing:border-box;background:#020617;color:#f8fafc;border:1px solid #334155;border-radius:10px;padding:10px 12px;font-size:13px;margin-bottom:10px}"
                        + ".btn-sec{background:#1e293b;color:#e2e8f0;border:1px solid #334155}"
                        + ".err{color:#f87171;font-size:12px;margin-top:6px;display:none}"
                        + "</style></head><body><div class='card'>"
                        + "<div style='font-size:44px'>&#128225;</div>"
                        + "<h2>Sem liga&ccedil;&atilde;o ao ZBIZ+</h2>"
                        + "<p>Verifique a internet ou atualize o endere&ccedil;o do servidor abaixo.</p>"
                        + "<button id='retryBtn' onclick=\"location.href=ZBIZConfig.getServerUrl()\">Tentar novamente</button>"
                        + "<div class='cfg'>"
                        + "<label for='srv'>Configurar novo servidor (HTTP/HTTPS)</label>"
                        + "<input id='srv' type='url' placeholder='https://seu-servidor/zbiz_plus/login' />"
                        + "<button class='btn-sec' onclick='saveSrv()'>Guardar e Conectar</button>"
                        + "<div id='err' class='err'>Informe um URL v&aacute;lido iniciando por http:// ou https://</div>"
                        + "</div></div>"
                        + "<script>"
                        + "document.getElementById('srv').value = ZBIZConfig.getServerUrl();"
                        + "function saveSrv(){var v=document.getElementById('srv').value.trim();"
                        + "if(!ZBIZConfig.setServerUrl(v)){document.getElementById('err').style.display='block';}}"
                        + "</script></body></html>";
                    view.loadDataWithBaseURL(null, html, "text/html", "UTF-8", null);
                }
            }
        });

        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onPermissionRequest(PermissionRequest request) {
                request.grant(request.getResources());
            }

            @Override
            public boolean onShowFileChooser(WebView view, ValueCallback<Uri[]> callback, FileChooserParams params) {
                if (fileCallback != null) fileCallback.onReceiveValue(null);
                fileCallback = callback;
                try {
                    startActivityForResult(params.createIntent(), FILE_CHOOSER);
                } catch (Exception e) {
                    fileCallback = null;
                    return false;
                }
                return true;
            }
        });

        if (checkSelfPermission(android.Manifest.permission.CAMERA) != android.content.pm.PackageManager.PERMISSION_GRANTED) {
            requestPermissions(new String[]{android.Manifest.permission.CAMERA}, 1);
        }

        if (savedInstanceState != null) {
            webView.restoreState(savedInstanceState);
        } else {
            webView.loadUrl(getServerUrl());
        }
    }

    @Override
    protected void onPause() {
        super.onPause();
        CookieManager.getInstance().flush();
    }

    @Override
    protected void onActivityResult(int requestCode, int resultCode, Intent data) {
        if (requestCode == FILE_CHOOSER && fileCallback != null) {
            fileCallback.onReceiveValue(WebChromeClient.FileChooserParams.parseResult(resultCode, data));
            fileCallback = null;
        } else {
            super.onActivityResult(requestCode, resultCode, data);
        }
    }

    @Override
    protected void onSaveInstanceState(Bundle outState) {
        super.onSaveInstanceState(outState);
        webView.saveState(outState);
    }

    @Override
    public boolean onKeyDown(int keyCode, KeyEvent event) {
        if (keyCode == KeyEvent.KEYCODE_BACK && webView.canGoBack()) {
            webView.goBack();
            return true;
        }
        return super.onKeyDown(keyCode, event);
    }
}
