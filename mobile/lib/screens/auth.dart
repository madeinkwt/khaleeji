import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../api.dart';

import '../state.dart';
import '../ui.dart';

/// Ask the user to log in first; returns true once logged in.
Future<bool> requireLogin(BuildContext context) async {
  final s = st(context);
  if (s.loggedIn) return true;
  final ok = await Navigator.of(context).pushNamed('/login');
  return ok == true || s.loggedIn;
}

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});
  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final phone = TextEditingController();
  String? busy;

  Future<void> send(String channel) async {
    final s = st(context);
    setState(() => busy = channel);
    try {
      final r = await s.api.post('/auth/send-code', {'phone': phone.text, 'channel': channel});
      if (!mounted) return;
      final ok = await Navigator.of(context).push<bool>(MaterialPageRoute(
          builder: (_) => VerifyScreen(
                phone: r['phone'],
                channel: r['channel'] ?? channel,
                demo: r['demo'] == true,
                codeLength: (r['code_length'] as num?)?.toInt() ?? 4,
                resendAfter: (r['resend_after'] as num?)?.toInt() ?? 60,
              )));
      if (ok == true && mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    } finally {
      if (mounted) setState(() => busy = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Screen(showCart: false, children: [
      const SizedBox(height: 10),
      Container(
        height: 220,
        decoration: BoxDecoration(gradient: stageGradient, borderRadius: BorderRadius.circular(28)),
        child: Stack(alignment: Alignment.bottomCenter, children: [
          PositionedDirectional(start: 24, bottom: 18, child: Image.asset('assets/demo/gallon.png', height: 110)),
          Positioned(bottom: 14, child: Image.asset('assets/demo/bottle.png', height: 190)),
          const PositionedDirectional(top: 14, end: 16, child: Logo(size: 34)),
        ]),
      ),
      Center(child: Text(s.t('login_title'), style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: K.navy))),
      Center(child: Text(s.t('login_sub'), style: const TextStyle(color: K.muted))),
      Glass(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(s.t('mobile'), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: K.muted)),
          const SizedBox(height: 6),
          Directionality(
            textDirection: TextDirection.ltr,
            child: Row(children: [
              Container(
                height: 50,
                padding: const EdgeInsets.symmetric(horizontal: 14),
                alignment: Alignment.center,
                decoration: BoxDecoration(color: K.page, borderRadius: BorderRadius.circular(14)),
                child: const Text('+965', style: TextStyle(fontWeight: FontWeight.w700, color: K.gulf)),
              ),
              const SizedBox(width: 8),
              Expanded(child: TextField(controller: phone, keyboardType: TextInputType.phone, maxLength: 8, decoration: const InputDecoration(counterText: ''))),
            ]),
          ),
          for (final (i, channel) in s.otpChannels.indexed) ...[
            SizedBox(height: i == 0 ? 16 : 10),
            SizedBox(
              width: double.infinity,
              child: channel == 'whatsapp'
                  ? BlueButton(
                      label: s.t('send_whatsapp'),
                      icon: Icons.chat_rounded,
                      color: K.whatsapp,
                      busy: busy == channel,
                      onPressed: busy == null ? () => send(channel) : null,
                    )
                  : BlueButton(
                      label: s.t(s.otpChannels.length > 1 ? 'send_sms' : 'send_code'),
                      ghost: i > 0,
                      busy: busy == channel,
                      onPressed: busy == null ? () => send(channel) : null,
                    ),
            ),
          ],
        ]),
      ),
    ]);
  }
}

class VerifyScreen extends StatefulWidget {
  const VerifyScreen({super.key, required this.phone, this.channel = 'sms', this.demo = false, this.codeLength = 4, this.resendAfter = 60});
  final String phone;
  final String channel;
  final bool demo;
  final int codeLength;
  final int resendAfter;
  @override
  State<VerifyScreen> createState() => _VerifyScreenState();
}

class _VerifyScreenState extends State<VerifyScreen> {
  final code = TextEditingController();
  bool busy = false;
  late int resendIn = widget.resendAfter;
  Timer? timer;

  int get digits => widget.demo ? 4 : widget.codeLength.clamp(4, 6).toInt();

  @override
  void initState() {
    super.initState();
    startTimer();
  }

  @override
  void dispose() {
    timer?.cancel();
    code.dispose();
    super.dispose();
  }

  void startTimer() {
    timer?.cancel();
    if (resendIn <= 0) return;
    timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (!mounted) return;
      setState(() => resendIn = resendIn <= 1 ? 0 : resendIn - 1);
      if (resendIn <= 0) timer?.cancel();
    });
  }

  Future<void> resend() async {
    if (resendIn > 0 || busy) return;
    final s = st(context);
    setState(() => busy = true);
    try {
      final r = await s.api.post('/auth/send-code', {'phone': widget.phone, 'channel': widget.channel});
      if (!mounted) return;
      setState(() {
        resendIn = (r['resend_after'] as num?)?.toInt() ?? 60;
        code.clear();
      });
      startTimer();
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.retryAfter > 0) {
        setState(() => resendIn = e.retryAfter);
        startTimer();
      }
      toast(context, e.message, error: true);
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> verify() async {
    final s = st(context);
    setState(() => busy = true);
    try {
      final r = await s.api.post('/auth/verify', {'phone': widget.phone, 'code': code.text, 'device_name': 'khaleeji-app'});
      await s.loggedInWith(r['token'], Map<String, dynamic>.from(r['user']));
      if (!mounted) return;
      if (r['user']['profile_complete'] != true) {
        await Navigator.of(context).push(MaterialPageRoute(builder: (_) => const WelcomeScreen()));
      }
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Screen(showCart: false, children: [
      const SizedBox(height: 30),
      const Center(child: LoadingMark(size: 84)),
      Center(child: Text(s.t('verify_title'), style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: K.navy))),
      Center(child: Text('${s.t(widget.channel == 'whatsapp' ? 'verify_sub_whatsapp' : 'verify_sub')} +965 ${widget.phone.substring(3)}', style: const TextStyle(color: K.muted))),
      Glass(
        child: Column(children: [
          TextField(
            controller: code,
            autofocus: true,
            keyboardType: TextInputType.number,
            maxLength: digits,
            textAlign: TextAlign.center,
            textDirection: TextDirection.ltr,
            style: const TextStyle(fontSize: 26, letterSpacing: 14, fontWeight: FontWeight.w800),
            decoration: const InputDecoration(counterText: ''),
            onChanged: (v) {
              if (v.length == digits) verify();
            },
          ),
          if (widget.demo) Padding(padding: const EdgeInsets.only(top: 8), child: Text(s.t('demo_hint'), style: const TextStyle(fontSize: 12, color: K.muted))),
          const SizedBox(height: 16),
          SizedBox(width: double.infinity, child: BlueButton(label: s.t('verify'), busy: busy, onPressed: verify)),
          const SizedBox(height: 10),
          TextButton(
            onPressed: resendIn > 0 || busy ? null : resend,
            child: Text(resendIn > 0 ? '${s.t('resend_wait')} $resendIn' : s.t('resend'), style: TextStyle(color: resendIn > 0 ? K.muted : K.azure, fontWeight: FontWeight.w700)),
          ),
        ]),
      ),
    ]);
  }
}

class WelcomeScreen extends StatefulWidget {
  const WelcomeScreen({super.key});
  @override
  State<WelcomeScreen> createState() => _WelcomeScreenState();
}

class _WelcomeScreenState extends State<WelcomeScreen> {
  final name = TextEditingController();
  bool busy = false;

  Future<void> save() async {
    final s = st(context);
    if (name.text.trim().isEmpty) return;
    setState(() => busy = true);
    try {
      await s.api.patch('/me', {'name': name.text.trim(), 'locale': s.lang});
      await s.refreshUser();
      if (mounted) Navigator.of(context).pop();
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Screen(showCart: false, title: s.t('complete_profile'), children: [
      Glass(
        child: Column(children: [
          Field(label: s.t('your_name'), controller: name),
          const SizedBox(height: 16),
          SizedBox(width: double.infinity, child: BlueButton(label: s.t('continue'), busy: busy, onPressed: save)),
        ]),
      ),
    ]);
  }
}
