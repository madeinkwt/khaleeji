import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../state.dart';
import '../ui.dart';
import 'auth.dart';
import 'cart.dart';
import 'pay.dart';

class CouponsTab extends StatefulWidget {
  const CouponsTab({super.key});
  @override
  State<CouponsTab> createState() => _CouponsTabState();
}

class _CouponsTabState extends State<CouponsTab> {
  int version = 0;
  final code = TextEditingController();

  Future<Map<String, dynamic>> load() async {
    final s = st(context);
    final books = await s.api.get('/coupon-books');
    final mine = s.loggedIn ? await s.api.get('/coupons') : {'data': []};
    return {'books': books['data'], 'mine': mine['data']};
  }

  void refresh() => setState(() => version++);

  Future<void> buy(Map<String, dynamic> book) async {
    if (!await requireLogin(context) || !mounted) return;
    String method = 'knet';
    final go = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white.withValues(alpha: .95),
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(28))),
      builder: (c) => StatefulBuilder(
        builder: (c, set) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(18),
            child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Text(book['name'], style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: K.gulf)),
              const SizedBox(height: 8),
              PayMethods(value: method, onChanged: (m) => set(() => method = m)),
              const SizedBox(height: 8),
              BlueButton(label: '${t(c, 'pay_title')} · ${money(book['price'])} ${t(c, 'kwd')}', onPressed: () => Navigator.of(c).pop(true)),
            ]),
          ),
        ),
      ),
    );
    if (go != true || !mounted) return;
    final s = st(context);
    try {
      final r = await s.api.post('/coupon-books/${book['id']}/buy', {'payment_method': method});
      if (!mounted) return;
      if (r['payment_url'] != null) {
        await openPayment(context, r['payment_url']);
      } else {
        toast(context, r['message'] ?? '');
      }
      await s.refreshUser();
      refresh();
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    }
  }

  Future<void> redeem() async {
    if (!await requireLogin(context) || !mounted) return;
    try {
      final r = await st(context).api.post('/coupons/redeem', {'code': code.text});
      if (!mounted) return;
      toast(context, r['message'] ?? '');
      code.clear();
      refresh();
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    }
  }

  Future<void> use(Map<String, dynamic> coupon) async {
    final s = st(context);
    List<Map<String, dynamic>> addresses = [];
    try {
      addresses = ((await s.api.get('/addresses'))['data'] as List).cast<Map<String, dynamic>>();
    } catch (_) {}
    if (!mounted) return;
    if (addresses.isEmpty) {
      Navigator.of(context).pushNamed('/addresses');
      return;
    }
    int qty = 1;
    Map<String, dynamic> address = addresses.first;
    final go = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white.withValues(alpha: .95),
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(28))),
      builder: (c) => StatefulBuilder(
        builder: (c, set) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(18),
            child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Text(t(c, 'use_coupons'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: K.gulf)),
              const SizedBox(height: 12),
              Row(children: [
                Expanded(child: Text(t(c, 'how_many'), style: const TextStyle(fontWeight: FontWeight.w700))),
                RoundIcon(Icons.remove_rounded, size: 32, soft: true, onTap: () => set(() => qty = (qty - 1).clamp(1, coupon['remaining'] as int))),
                SizedBox(width: 36, child: Text('$qty', textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16))),
                RoundIcon(Icons.add_rounded, size: 32, onTap: () => set(() => qty = (qty + 1).clamp(1, coupon['remaining'] as int))),
              ]),
              const SizedBox(height: 12),
              for (final a in addresses)
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: Icon(address['id'] == a['id'] ? Icons.radio_button_checked_rounded : Icons.radio_button_off_rounded, color: K.azure),
                  title: Text(a['summary'] ?? '', style: const TextStyle(fontSize: 12)),
                  onTap: () => set(() => address = a),
                ),
              const SizedBox(height: 8),
              BlueButton(label: t(c, 'place_order'), onPressed: () => Navigator.of(c).pop(true)),
            ]),
          ),
        ),
      ),
    );
    if (go != true || !mounted) return;
    try {
      final r = await s.api.post('/coupons/${coupon['id']}/use', {'qty': qty, 'address_id': address['id']});
      if (!mounted) return;
      Navigator.of(context).pushNamed('/order', arguments: r['order']['number']);
      refresh();
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Loader<Map<String, dynamic>>(
      key: ValueKey('coupons-${s.lang}-${s.loggedIn}-$version'),
      load: load,
      builder: (context, data, reload) {
        final books = (data['books'] as List).cast<Map<String, dynamic>>();
        final mine = (data['mine'] as List).cast<Map<String, dynamic>>();
        return Screen(title: s.t('coupons'), onRefresh: reload, children: [
          if (s.loggedIn) ...[
            SectionTitle(s.t('my_coupons')),
            if (mine.isEmpty) EmptyState(icon: Icons.confirmation_number_rounded, text: s.t('no_coupons')),
            for (final c in mine)
              _Ticket(
                art: ProductArt(product: c['product'], height: 50),
                title: c['product']?['name'] ?? '',
                sub: '${c['remaining']} / ${c['total']} ${s.t('left')}',
                action: BlueButton(label: s.t('use_coupons'), small: true, onPressed: () => use(c)),
              ),
          ],
          SectionTitle(s.t('buy_coupons')),
          for (final b in books)
            _Ticket(
              art: ProductArt(product: b['product'], height: 50),
              title: b['name'],
              sub: '${b['coupons']} ${s.t('coupons_count')}${(b['bonus_coupons'] ?? 0) > 0 ? ' + ${b['bonus_coupons']} ${s.t('free_bonus')}' : ''}',
              action: BlueButton(label: '${money(b['price'])} ${s.t('kwd')}', small: true, onPressed: () => buy(b)),
            ),
          SectionTitle(s.t('paper_coupon')),
          Glass(
            child: Row(children: [
              Expanded(child: TextField(controller: code, textDirection: TextDirection.ltr, decoration: InputDecoration(hintText: s.t('coupon_code')))),
              const SizedBox(width: 10),
              BlueButton(label: s.t('redeem'), onPressed: redeem),
            ]),
          ),
        ]);
      },
    );
  }
}

class _Ticket extends StatelessWidget {
  const _Ticket({required this.art, required this.title, required this.sub, required this.action});
  final Widget art;
  final String title;
  final String sub;
  final Widget action;
  @override
  Widget build(BuildContext context) => Glass(
        child: Row(children: [
          SizedBox(width: 56, child: art),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
              const SizedBox(height: 4),
              Text(sub, style: const TextStyle(fontSize: 12, color: K.muted)),
            ]),
          ),
          action,
        ]),
      );
}
