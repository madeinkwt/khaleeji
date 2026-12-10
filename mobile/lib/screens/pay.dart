import 'package:material_ui/material_ui.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../ui.dart';

/// Opens the online payment page (KNET / card / Apple Pay) and closes when the
/// server lands on /pay/app/{uuid}/done. Returns once the page closes.
Future<void> openPayment(BuildContext context, String url) =>
    Navigator.of(context).push(MaterialPageRoute(fullscreenDialog: true, builder: (_) => PayScreen(url: url)));

class PayScreen extends StatefulWidget {
  const PayScreen({super.key, required this.url});
  final String url;
  @override
  State<PayScreen> createState() => _PayScreenState();
}

class _PayScreenState extends State<PayScreen> {
  late final WebViewController controller;
  bool loading = true;
  bool closing = false;

  @override
  void initState() {
    super.initState();
    controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(K.page)
      ..setNavigationDelegate(NavigationDelegate(
        onPageStarted: (_) => setState(() => loading = true),
        onPageFinished: (url) {
          setState(() => loading = false);
          if (url.contains('/pay/app/') && url.endsWith('/done') && !closing) {
            closing = true;
            Future.delayed(const Duration(milliseconds: 1400), () {
              if (mounted) Navigator.of(context).pop();
            });
          }
        },
      ))
      ..loadRequest(Uri.parse(widget.url));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: K.page,
      appBar: AppBar(
        backgroundColor: K.page,
        elevation: 0,
        title: Text(t(context, 'pay_title'), style: const TextStyle(color: K.gulf, fontWeight: FontWeight.w700)),
        centerTitle: true,
        leading: IconButton(icon: const Icon(Icons.close_rounded, color: K.azure), onPressed: () => Navigator.of(context).pop()),
      ),
      body: Stack(children: [
        WebViewWidget(controller: controller),
        if (loading) const LinearProgressIndicator(color: K.azure, backgroundColor: K.mist),
      ]),
    );
  }
}
