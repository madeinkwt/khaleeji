import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../state.dart';
import '../ui.dart';
import 'auth.dart';

class LoginPrompt extends StatelessWidget {
  const LoginPrompt({super.key, required this.title});
  final String title;
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Screen(title: title, children: [
      EmptyState(icon: Icons.lock_rounded, text: s.t('login_required'), action: s.t('login'), onAction: () => requireLogin(context)),
    ]);
  }
}

Widget statusPill(Map<String, dynamic> o) {
  final st = o['status'];
  return Pill(o['status_label'] ?? '', bad: st == 'cancelled', off: st == 'delivered');
}

class OrdersTab extends StatelessWidget {
  const OrdersTab({super.key});
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    if (!s.loggedIn) return LoginPrompt(title: s.t('my_orders'));
    return Loader<Map<String, dynamic>>(
      key: ValueKey('orders-${s.lang}-${s.user?['points']}-${s.user?['wallet_balance']}'),
      load: () => s.api.get('/orders'),
      builder: (context, data, reload) {
        final orders = (data['data'] as List).cast<Map<String, dynamic>>();
        return Screen(title: s.t('my_orders'), onRefresh: reload, children: [
          if (orders.isEmpty) EmptyState(icon: Icons.receipt_long_rounded, text: s.t('no_orders')),
          for (final o in orders)
            Glass(
              onTap: () => Navigator.of(context).pushNamed('/order', arguments: o['number']),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Row(children: [
                  Expanded(child: Text('${s.t('order')} #${o['number']}', style: const TextStyle(fontWeight: FontWeight.w700))),
                  statusPill(o),
                ]),
                const SizedBox(height: 6),
                Text(o['address'] ?? '', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12, color: K.muted)),
                const SizedBox(height: 6),
                Row(children: [
                  Expanded(child: Text((o['created_at'] ?? '').toString().substring(0, 10), style: const TextStyle(fontSize: 12, color: K.muted2))),
                  Text('${money(o['total'])} ${s.t('kwd')}', style: const TextStyle(fontWeight: FontWeight.w700, color: K.gulf)),
                ]),
              ]),
            ),
        ]);
      },
    );
  }
}

class OrderScreen extends StatelessWidget {
  const OrderScreen({super.key, required this.number});
  final String number;
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Scaffold(
      backgroundColor: K.page,
      body: Loader<Map<String, dynamic>>(
        load: () => s.api.get('/orders/$number'),
        builder: (context, data, reload) {
          final o = data['data'] as Map<String, dynamic>;
          final items = (o['items'] as List).cast<Map<String, dynamic>>();
          return Screen(title: '#${o['number']}', onRefresh: reload, children: [
            Glass(
              tint: true,
              child: Column(children: [
                Icon(o['payment_status'] == 'paid' ? Icons.check_circle_rounded : Icons.schedule_rounded, color: K.azure, size: 44),
                const SizedBox(height: 8),
                statusPill(o),
                const SizedBox(height: 8),
                Text('${money(o['total'])} ${s.t('kwd')}', style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w800, color: K.gulf)),
                if ((o['points_earned'] ?? 0) > 0 && o['payment_status'] == 'paid')
                  Text('${s.t('earn_points')} ${o['points_earned']} ${s.t('pts')}', style: const TextStyle(color: K.muted, fontSize: 12)),
              ]),
            ),
            Glass(
              child: Row(children: [
                Icon(o['destination'] == 'mosque' ? Icons.mosque_rounded : Icons.location_on_rounded, color: K.azure),
                const SizedBox(width: 12),
                Expanded(child: Text(o['address'] ?? '', style: const TextStyle(fontSize: 13))),
              ]),
            ),
            SectionTitle(s.t('items')),
            Glass(
              child: Column(children: [
                for (final i in items)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 6),
                    child: Row(children: [
                      Expanded(child: Text('${i['quantity']} × ${i['name']}', style: const TextStyle(fontSize: 13))),
                      Text(money(i['total']), style: const TextStyle(fontWeight: FontWeight.w700)),
                    ]),
                  ),
                const Divider(color: K.line),
                _line(s.t('subtotal'), money(o['subtotal'])),
                _line(s.t('delivery_fee'), money(o['delivery_fee'])),
                if ((o['discount'] ?? 0) > 0) _line(s.t('discount'), '- ${money(o['discount'])}'),
                _line(s.t('total'), '${money(o['total'])} ${s.t('kwd')}', bold: true),
              ]),
            ),
            Glass(
              child: Row(children: [
                const Icon(Icons.payments_rounded, color: K.azure),
                const SizedBox(width: 12),
                Expanded(child: Text(s.t('pay_${o['payment_method']}'), style: const TextStyle(fontWeight: FontWeight.w700))),
              ]),
            ),
          ]);
        },
      ),
    );
  }

  Widget _line(String a, String b, {bool bold = false}) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 4),
        child: Row(children: [
          Expanded(child: Text(a, style: TextStyle(fontWeight: bold ? FontWeight.w800 : FontWeight.w400, color: bold ? K.gulf : K.muted))),
          Text(b, style: TextStyle(fontWeight: FontWeight.w700, color: bold ? K.gulf : K.ink)),
        ]),
      );
}
