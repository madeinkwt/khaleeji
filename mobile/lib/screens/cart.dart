import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../state.dart';
import '../ui.dart';
import 'account.dart';
import 'auth.dart';
import 'mosques.dart';
import 'pay.dart';

const payIcons = {
  'wallet': Icons.account_balance_wallet_rounded,
  'knet': Icons.credit_card_rounded,
  'card': Icons.credit_card_rounded,
  'apple_pay': Icons.phone_iphone_rounded,
};

/// Radio list of payment methods; wallet shows the balance.
class PayMethods extends StatelessWidget {
  const PayMethods({super.key, required this.value, required this.onChanged, this.wallet = true});
  final String value;
  final ValueChanged<String> onChanged;
  final bool wallet;
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final methods = [if (wallet) 'wallet', 'knet', 'card', 'apple_pay'];
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      SectionTitle(s.t('payment_method')),
      const SizedBox(height: 8),
      for (final m in methods)
        Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: Glass(
            tint: value == m,
            onTap: () => onChanged(m),
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            child: Row(children: [
              Icon(payIcons[m], color: K.azure),
              const SizedBox(width: 12),
              Expanded(child: Text(s.t('pay_$m'), style: const TextStyle(fontWeight: FontWeight.w700))),
              if (m == 'wallet') Text('${money(s.user?['wallet_balance'] ?? 0)} ${s.t('kwd')}', style: const TextStyle(color: K.muted, fontSize: 12)),
              const SizedBox(width: 8),
              Icon(value == m ? Icons.radio_button_checked_rounded : Icons.radio_button_off_rounded, color: K.azure),
            ]),
          ),
        ),
    ]);
  }
}

class CartScreen extends StatelessWidget {
  const CartScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final ids = s.cart.keys.toList();
    double subtotal = 0;
    for (final id in ids) {
      subtotal += ((s.products[id]?['price'] ?? 0) as num) * s.cart[id]!;
    }
    return Screen(
      title: s.t('cart'),
      showCart: false,
      bottom: ids.isEmpty
          ? null
          : BlueButton(
              label: '${s.t('checkout')} · ${money(subtotal)} ${s.t('kwd')}',
              onPressed: () async {
                if (await requireLogin(context) && context.mounted) Navigator.of(context).pushNamed('/checkout');
              },
            ),
      children: [
        if (ids.isEmpty)
          EmptyState(icon: Icons.shopping_cart_rounded, text: s.t('cart_empty'), action: s.t('browse_shop'), onAction: () => Navigator.of(context).pop())
        else
          for (final id in ids)
            Glass(
              padding: const EdgeInsets.all(12),
              child: Row(children: [
                SizedBox(width: 64, child: ProductArt(product: s.products[id], height: 56)),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(s.products[id]?['name'] ?? '', style: const TextStyle(fontWeight: FontWeight.w700)),
                    Text(s.products[id]?['pack'] ?? '', style: const TextStyle(fontSize: 11, color: K.muted)),
                    const SizedBox(height: 4),
                    Text('${money(s.products[id]?['price'])} ${s.t('kwd')}', style: const TextStyle(fontWeight: FontWeight.w700, color: K.gulf)),
                  ]),
                ),
                RoundIcon(Icons.remove_rounded, size: 30, soft: true, onTap: () => s.setQty(s.products[id]!, s.cart[id]! - 1)),
                SizedBox(width: 28, child: Text('${s.cart[id]}', textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.w700))),
                RoundIcon(Icons.add_rounded, size: 30, onTap: () => s.setQty(s.products[id]!, s.cart[id]! + 1)),
              ]),
            ),
      ],
    );
  }
}

class CheckoutScreen extends StatefulWidget {
  const CheckoutScreen({super.key});
  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  List<Map<String, dynamic>> addresses = [];
  Map<String, dynamic>? address;
  Map<String, dynamic>? quote;
  String method = 'knet';
  bool usePoints = false;
  bool busy = false;
  final notes = TextEditingController();

  @override
  void initState() {
    super.initState();
    loadAddresses();
  }

  Future<void> loadAddresses() async {
    final s = st(context);
    try {
      final r = await s.api.get('/addresses');
      addresses = (r['data'] as List).cast<Map<String, dynamic>>();
      address = addresses.isEmpty ? null : addresses.firstWhere((a) => a['id'] == address?['id'], orElse: () => addresses.first);
      await s.refreshUser();
    } catch (_) {}
    await requote();
  }

  Map<String, dynamic> body() {
    final s = st(context);
    return {
      'items': s.cartItems,
      'destination': s.destination,
      'address_id': s.destination == 'home' ? (address?['id']) : null,
      'mosque_id': s.destination == 'mosque' ? (s.mosque?['id']) : null,
      'payment_method': method,
      'use_points': usePoints,
      'notes': notes.text,
    };
  }

  Future<void> requote() async {
    try {
      final q = await st(context).api.post('/cart/quote', body());
      if (mounted) setState(() => quote = q);
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    }
  }

  Future<void> place() async {
    final s = st(context);
    setState(() => busy = true);
    try {
      final r = await s.api.post('/orders', body());
      final number = r['order']['number'] as String;
      s.clearCart();
      if (!mounted) return;
      if (r['payment_url'] != null) await openPayment(context, r['payment_url']);
      await s.refreshUser();
      if (mounted) Navigator.of(context).pushNamedAndRemoveUntil('/order', (route) => route.isFirst, arguments: number);
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final q = quote;
    final mosque = s.destination == 'mosque';
    final ready = mosque ? s.mosque != null : address != null;
    return Screen(
      title: s.t('checkout'),
      showCart: false,
      bottom: BlueButton(label: s.t('place_order'), busy: busy, onPressed: ready && q != null && (q['lines'] as List).isNotEmpty ? place : null),
      children: [
        SectionTitle(s.t('deliver_to')),
        Glass(
          padding: const EdgeInsets.all(4),
          child: Row(children: [
            for (final d in ['home', 'mosque'])
              Expanded(
                child: GestureDetector(
                  onTap: () {
                    s.setDestination(d);
                    requote();
                  },
                  child: Container(
                    height: 40,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(color: s.destination == d ? Colors.white : null, borderRadius: BorderRadius.circular(14)),
                    child: Text(s.t('to_$d'), style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13, color: s.destination == d ? K.gulf : K.muted2)),
                  ),
                ),
              ),
          ]),
        ),
        if (mosque)
          Glass(
            onTap: () async {
              await pickMosque(context);
              requote();
            },
            child: Row(children: [
              const Icon(Icons.mosque_rounded, color: K.azure),
              const SizedBox(width: 12),
              Expanded(child: Text(s.mosque?['name'] ?? s.t('select_mosque'), style: const TextStyle(fontWeight: FontWeight.w700))),
              Text(s.t('change'), style: const TextStyle(color: K.azure, fontWeight: FontWeight.w700, fontSize: 13)),
            ]),
          )
        else if (addresses.isEmpty)
          Glass(
            onTap: () async {
              await Navigator.of(context).push(MaterialPageRoute(builder: (_) => const AddressForm()));
              loadAddresses();
            },
            child: Row(children: [
              const Icon(Icons.add_location_alt_rounded, color: K.azure),
              const SizedBox(width: 12),
              Text(s.t('add_address'), style: const TextStyle(fontWeight: FontWeight.w700, color: K.azure)),
            ]),
          )
        else
          for (final a in addresses)
            Glass(
              tint: address?['id'] == a['id'],
              onTap: () {
                setState(() => address = a);
                requote();
              },
              padding: const EdgeInsets.all(14),
              child: Row(children: [
                const Icon(Icons.location_on_rounded, color: K.azure),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    if ((a['label'] ?? '').toString().isNotEmpty) Text(a['label'], style: const TextStyle(fontWeight: FontWeight.w700)),
                    Text(a['summary'] ?? '', style: const TextStyle(fontSize: 12, color: K.muted)),
                  ]),
                ),
                Icon(address?['id'] == a['id'] ? Icons.radio_button_checked_rounded : Icons.radio_button_off_rounded, color: K.azure),
              ]),
            ),
        PayMethods(value: method, onChanged: (m) => setState(() => method = m)),
        if (q != null && (q['redeemable_points'] ?? 0) > 0)
          Glass(
            child: Row(children: [
              const Icon(Icons.stars_rounded, color: K.azure),
              const SizedBox(width: 12),
              Expanded(
                child: Text('${s.t('use_points')} (${q['redeemable_points']} = ${money(q['redeemable_value'])} ${s.t('kwd')})',
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
              ),
              Switch(value: usePoints, onChanged: (v) {
                setState(() => usePoints = v);
                requote();
              }),
            ]),
          ),
        Field(label: s.t('notes'), controller: notes, maxLines: 2),
        if (q != null)
          Glass(
            child: Column(children: [
              _row(s.t('subtotal'), '${money(q['subtotal'])} ${s.t('kwd')}'),
              _row(s.t('delivery_fee'), (q['delivery_fee'] ?? 0) == 0 ? s.t('free') : '${money(q['delivery_fee'])} ${s.t('kwd')}'),
              if ((q['discount'] ?? 0) > 0) _row(s.t('discount'), '- ${money(q['discount'])} ${s.t('kwd')}'),
              const Divider(color: K.line),
              _row(s.t('total'), '${money(q['total'])} ${s.t('kwd')}', bold: true),
            ]),
          ),
      ],
    );
  }

  Widget _row(String a, String b, {bool bold = false}) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 5),
        child: Row(children: [
          Expanded(child: Text(a, style: TextStyle(fontWeight: bold ? FontWeight.w800 : FontWeight.w400, color: bold ? K.gulf : K.ink))),
          Text(b, style: TextStyle(fontWeight: bold ? FontWeight.w800 : FontWeight.w700, color: bold ? K.gulf : K.ink, fontSize: bold ? 16 : 14)),
        ]),
      );
}
