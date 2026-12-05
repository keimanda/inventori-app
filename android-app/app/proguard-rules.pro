# Keep Stockify AndroidBridge methods for WebView JS print bridge
-keepclassmembers class id.my.stockifypos.app.MainActivity$AndroidBridge {
    @android.webkit.JavascriptInterface <methods>;
}
