import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../state.dart';
import '../ui.dart';
import 'cart.dart';
import 'mosques.dart';
import 'orders.dart';
import 'pay.dart';

class _Row extends StatelessWidget {
  const _Row(this.icon, this.label, this.onTap);
  final IconData icon;
  final String label;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) => InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          child: Row(children: [
            Icon(icon, color: K.azure),
            const SizedBox(width: 12),
            Expanded(child: Text(label, style: const TextStyle(fontWeight: FontWeight.w700))),
            const SizedBox(width: 6),
            Icon(Directionality.of(context) == TextDirection.rtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded, color: K.azure),
          ]),
        ),
      );
}

class AccountTab extends StatelessWidget {
  const AccountTab({super.key});
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final u = s.user;
    final nav = Navigator.of(context);
    return Screen(title: s.t('account'), onRefresh: s.loggedIn ? s.refreshUser : null, children: [
      if (u != null)
        Glass(
          tint: true,
          child: Row(children: [
            const CircleAvatar(radius: 26, backgroundColor: Colors.white, child: Icon(Icons.person_rounded, color: K.azure, size: 30)),
            const SizedBox(width: 12),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(u['name'] ?? '', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: K.gulf)),
                Text('+${u['phone']}', textDirection: TextDirection.ltr, style: const TextStyle(color: K.muted, fontSize: 12)),
              ]),
            ),
            GestureDetector(onTap: () => nav.pushNamed('/profile'), child: const Icon(Icons.edit_rounded, color: K.azure)),
          ]),
        )
      else
        EmptyState(icon: Icons.person_rounded, text: s.t('login_sub'), action: s.t('login'), onAction: () => nav.pushNamed('/login')),
      if (u != null)
        Row(children: [
          Expanded(child: _Stat(icon: Icons.account_balance_wallet_rounded, label: s.t('wallet_balance'), value: '${money(u['wallet_balance'])} ${s.t('kwd')}', onTap: () => nav.pushNamed('/wallet'))),
          const SizedBox(width: 12),
          Expanded(child: _Stat(icon: Icons.stars_rounded, label: s.t('points'), value: '${u['points']} ${s.t('pts')}', onTap: () => nav.pushNamed('/points'))),
        ]),
      Glass(
        padding: EdgeInsets.zero,
        child: Column(children: [
          _Row(Icons.calendar_month_rounded, s.t('packages'), () => nav.pushNamed('/packages')),
          if (u != null) _Row(Icons.event_repeat_rounded, s.t('my_subscriptions'), () => nav.pushNamed('/subscriptions')),
          if (u != null) _Row(Icons.location_on_rounded, s.t('addresses'), () => nav.pushNamed('/addresses')),
          _Row(Icons.language_rounded, s.t('language'), () => s.setLang(s.lang == 'ar' ? 'en' : 'ar')),
          _Row(Icons.help_rounded, s.t('faq'), () => nav.pushNamed('/faq')),
          _Row(Icons.article_outlined, s.t('terms'), () => nav.pushNamed('/terms')),
          if (u != null) _Row(Icons.logout_rounded, s.t('logout'), () => s.logout()),
        ]),
      ),
    ]);
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.icon, required this.label, required this.value, required this.onTap});
  final IconData icon;
  final String label;
  final String value;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) => Glass(
        onTap: onTap,
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Icon(icon, color: K.azure),
          const SizedBox(height: 8),
          Text(label, style: const TextStyle(fontSize: 12, color: K.muted)),
          Text(value, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: K.gulf)),
        ]),
      );
}

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});
  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  late final name = TextEditingController(text: st(context).user?['name'] ?? '');
  late final email = TextEditingController(text: st(context).user?['email'] ?? '');
  bool busy = false;

  Future<void> save() async {
    final s = st(context);
    setState(() => busy = true);
    try {
      await s.api.patch('/me', {'name': name.text, 'email': email.text.isEmpty ? null : email.text});
      await s.refreshUser();
      if (mounted) {
        toast(context, s.t('saved'));
        Navigator.of(context).pop();
      }
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Screen(title: s.t('edit_profile'), showCart: false, children: [
      Glass(
        child: Column(children: [
          Field(label: s.t('your_name'), controller: name),
          const SizedBox(height: 12),
          Field(label: s.t('email'), controller: email, keyboard: TextInputType.emailAddress, ltr: true),
          const SizedBox(height: 16),
          SizedBox(width: double.infinity, child: BlueButton(label: s.t('save'), busy: busy, onPressed: save)),
        ]),
      ),
    ]);
  }
}

class WalletScreen extends StatefulWidget {
  const WalletScreen({super.key});
  @override
  State<WalletScreen> createState() => _WalletScreenState();
}

class _WalletScreenState extends State<WalletScreen> {
  final amount = TextEditingController(text: '10');
  String method = 'knet';
  int version = 0;

  Future<void> topup() async {
    final s = st(context);
    try {
      final r = await s.api.post('/wallet/topup', {'amount': num.tryParse(amount.text) ?? 0, 'payment_method': method});
      if (!mounted) return;
      await openPayment(context, r['payment_url']);
      await s.refreshUser();
      if (mounted) setState(() => version++);
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    if (!s.loggedIn) return LoginPrompt(title: s.t('wallet'));
    return Scaffold(
      backgroundColor: K.page,
      body: Loader<Map<String, dynamic>>(
        key: ValueKey('wallet-$version'),
        load: () => s.api.get('/wallet'),
        builder: (context, data, reload) {
          final tx = (data['data'] as List).cast<Map<String, dynamic>>();
          return Screen(title: s.t('wallet'), showCart: false, onRefresh: reload, children: [
            Glass(
              tint: true,
              child: Column(children: [
                Text(s.t('wallet_balance'), style: const TextStyle(color: K.muted)),
                Text('${money(data['balance'])} ${s.t('kwd')}', style: const TextStyle(fontSize: 32, fontWeight: FontWeight.w800, color: K.gulf)),
                const SizedBox(height: 4),
                Text(data['note'] ?? s.t('wallet_note'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 11, color: K.muted)),
              ]),
            ),
            SectionTitle(s.t('top_up')),
            Wrap(spacing: 8, children: [
              for (final v in [5, 10, 20, 50])
                ChoiceChip(
                  label: Text('$v ${s.t('kwd')}'),
                  selected: amount.text == '$v',
                  selectedColor: K.azure.withValues(alpha: .16),
                  backgroundColor: Colors.white,
                  side: const BorderSide(color: K.border),
                  showCheckmark: false,
                  onSelected: (_) => setState(() => amount.text = '$v'),
                ),
            ]),
            Field(label: s.t('amount'), controller: amount, keyboard: const TextInputType.numberWithOptions(decimal: true), ltr: true),
            PayMethods(value: method, wallet: false, onChanged: (m) => setState(() => method = m)),
            BlueButton(label: s.t('top_up'), icon: Icons.add_rounded, onPressed: topup),
            SectionTitle(s.t('transactions')),
            if (tx.isEmpty) EmptyState(icon: Icons.receipt_rounded, text: s.t('no_transactions')),
            if (tx.isNotEmpty)
              Glass(
                padding: EdgeInsets.zero,
                child: Column(children: [
                  for (final x in tx)
                    ListTile(
                      title: Text(x['description'] ?? x['label'] ?? '', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                      subtitle: Text((x['created_at'] ?? '').toString().substring(0, 10), style: const TextStyle(fontSize: 11, color: K.muted)),
                      trailing: Text('${(x['amount'] as num) > 0 ? '+' : ''}${money(x['amount'])}',
                          style: TextStyle(fontWeight: FontWeight.w800, color: (x['amount'] as num) > 0 ? K.azure : K.ink)),
                    ),
                ]),
              ),
          ]);
        },
      ),
    );
  }
}

class PointsScreen extends StatelessWidget {
  const PointsScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    if (!s.loggedIn) return LoginPrompt(title: s.t('points'));
    return Scaffold(
      backgroundColor: K.page,
      body: Loader<Map<String, dynamic>>(
        load: () => s.api.get('/points'),
        builder: (context, data, reload) {
          final list = (data['data'] as List).cast<Map<String, dynamic>>();
          final earn = data['points_per_kwd'], redeem = data['points_per_kwd_redeem'];
          return Screen(title: s.t('points'), showCart: false, onRefresh: reload, children: [
            Glass(
              tint: true,
              child: Column(children: [
                const Icon(Icons.stars_rounded, color: K.azure, size: 40),
                Text('${data['points']}', style: const TextStyle(fontSize: 34, fontWeight: FontWeight.w800, color: K.gulf)),
                Text(s.lang == 'ar' ? 'اكسب $earn نقاط لكل دينار، وكل $redeem نقطة = خصم دينار' : 'Earn $earn points per KWD. Every $redeem points = KWD 1 off',
                    textAlign: TextAlign.center, style: const TextStyle(fontSize: 12, color: K.muted)),
              ]),
            ),
            SectionTitle(s.t('points_history')),
            if (list.isEmpty) EmptyState(icon: Icons.stars_rounded, text: s.t('no_transactions')),
            if (list.isNotEmpty)
              Glass(
                padding: EdgeInsets.zero,
                child: Column(children: [
                  for (final p in list)
                    ListTile(
                      title: Text('${p['label']} ${p['reference'] ?? ''}', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                      subtitle: Text((p['created_at'] ?? '').toString().substring(0, 10), style: const TextStyle(fontSize: 11, color: K.muted)),
                      trailing: Text('${(p['points'] as num) > 0 ? '+' : ''}${p['points']}',
                          style: TextStyle(fontWeight: FontWeight.w800, color: (p['points'] as num) > 0 ? K.azure : K.ink)),
                    ),
                ]),
              ),
          ]);
        },
      ),
    );
  }
}

class AddressesScreen extends StatefulWidget {
  const AddressesScreen({super.key});
  @override
  State<AddressesScreen> createState() => _AddressesScreenState();
}

class _AddressesScreenState extends State<AddressesScreen> {
  int version = 0;
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Scaffold(
      backgroundColor: K.page,
      body: Loader<Map<String, dynamic>>(
        key: ValueKey('addr-$version'),
        load: () => s.api.get('/addresses'),
        builder: (context, data, reload) {
          final list = (data['data'] as List).cast<Map<String, dynamic>>();
          Future<void> open([Map<String, dynamic>? a]) async {
            await Navigator.of(context).push(MaterialPageRoute(builder: (_) => AddressForm(address: a)));
            setState(() => version++);
          }

          return Screen(
            title: s.t('addresses'),
            showCart: false,
            onRefresh: reload,
            bottom: BlueButton(label: s.t('add_address'), icon: Icons.add_rounded, onPressed: () => open()),
            children: [
              if (list.isEmpty) EmptyState(icon: Icons.location_on_rounded, text: s.t('no_addresses')),
              for (final a in list)
                Glass(
                  onTap: () => open(a),
                  child: Row(children: [
                    Icon(a['type'] == 'office' ? Icons.business_rounded : a['type'] == 'apartment' ? Icons.apartment_rounded : Icons.home_rounded, color: K.azure),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Row(children: [
                          Text((a['label'] ?? '').toString().isEmpty ? s.t(a['type'] == 'apartment' ? 'apartment_t' : a['type']) : a['label'],
                              style: const TextStyle(fontWeight: FontWeight.w700)),
                          if (a['is_default'] == true) ...[const SizedBox(width: 8), Pill(s.t('make_default'))],
                        ]),
                        Text(a['summary'] ?? '', style: const TextStyle(fontSize: 12, color: K.muted)),
                      ]),
                    ),
                    const Icon(Icons.edit_rounded, color: K.azure, size: 18),
                  ]),
                ),
            ],
          );
        },
      ),
    );
  }
}

class AddressForm extends StatefulWidget {
  const AddressForm({super.key, this.address});
  final Map<String, dynamic>? address;
  @override
  State<AddressForm> createState() => _AddressFormState();
}

class _AddressFormState extends State<AddressForm> {
  late final a = widget.address ?? {};
  late final label = TextEditingController(text: a['label'] ?? '');
  late final block = TextEditingController(text: a['block'] ?? '');
  late final street = TextEditingController(text: a['street'] ?? '');
  late final avenue = TextEditingController(text: a['avenue'] ?? '');
  late final building = TextEditingController(text: a['building'] ?? '');
  late final floor = TextEditingController(text: a['floor'] ?? '');
  late final apartment = TextEditingController(text: a['apartment'] ?? '');
  late final notes = TextEditingController(text: a['notes'] ?? '');
  late String type = a['type'] ?? 'house';
  late int? area = a['area_id'];
  late bool isDefault = a['is_default'] ?? false;
  List<Map<String, dynamic>> areas = [];
  bool busy = false;

  @override
  void initState() {
    super.initState();
    loadAreas(st(context)).then((x) => mounted ? setState(() => areas = x) : null).catchError((_) => null);
  }

  Future<void> save() async {
    final s = st(context);
    setState(() => busy = true);
    final body = {
      'label': label.text, 'type': type, 'area_id': area, 'block': block.text, 'street': street.text, 'avenue': avenue.text,
      'building': building.text, 'floor': floor.text, 'apartment': apartment.text, 'notes': notes.text, 'is_default': isDefault,
    };
    try {
      if (a['id'] != null) {
        await s.api.put('/addresses/${a['id']}', body);
      } else {
        await s.api.post('/addresses', body);
      }
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> remove() async {
    try {
      await st(context).api.delete('/addresses/${a['id']}');
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    Widget two(Widget x, Widget y) => Row(crossAxisAlignment: CrossAxisAlignment.start, children: [Expanded(child: x), const SizedBox(width: 10), Expanded(child: y)]);
    return Screen(
      title: a['id'] != null ? s.t('addresses') : s.t('add_address'),
      showCart: false,
      bottom: BlueButton(label: s.t('save'), busy: busy, onPressed: save),
      children: [
        Glass(
          padding: const EdgeInsets.all(4),
          child: Row(children: [
            for (final ty in ['house', 'apartment', 'office'])
              Expanded(
                child: GestureDetector(
                  onTap: () => setState(() => type = ty),
                  child: Container(
                    height: 40,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(color: type == ty ? Colors.white : null, borderRadius: BorderRadius.circular(14)),
                    child: Text(s.t(ty == 'apartment' ? 'apartment_t' : ty),
                        style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13, color: type == ty ? K.gulf : K.muted2)),
                  ),
                ),
              ),
          ]),
        ),
        Glass(
          child: Column(children: [
            areaDropdown(s, areas, area, (v) => setState(() => area = v)),
            const SizedBox(height: 12),
            two(Field(label: s.t('block'), controller: block), Field(label: s.t('street'), controller: street)),
            const SizedBox(height: 12),
            two(Field(label: '${s.t('avenue')} (${s.t('optional')})', controller: avenue), Field(label: s.t('building'), controller: building)),
            if (type != 'house') ...[
              const SizedBox(height: 12),
              two(Field(label: s.t('floor'), controller: floor), Field(label: s.t('apartment'), controller: apartment)),
            ],
            const SizedBox(height: 12),
            Field(label: s.t('label'), controller: label),
            const SizedBox(height: 12),
            Field(label: s.t('notes'), controller: notes, maxLines: 2),
            const SizedBox(height: 6),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: Text(s.t('make_default'), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
              value: isDefault,
              onChanged: (v) => setState(() => isDefault = v),
            ),
          ]),
        ),
        if (a['id'] != null) Center(child: TextButton(onPressed: remove, child: Text(s.t('delete'), style: const TextStyle(color: K.warn)))),
      ],
    );
  }
}

class _SaveBadge extends StatelessWidget {
  const _SaveBadge(this.percent);
  final String percent;
  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
        decoration: BoxDecoration(color: K.navy, borderRadius: BorderRadius.circular(99)),
        child: Text(Provider.of<AppState>(context).t('save_percent').replaceAll(':percent', percent),
            style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w800)),
      );
}

class PackagesScreen extends StatelessWidget {
  const PackagesScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Scaffold(
      backgroundColor: K.page,
      body: Loader<Map<String, dynamic>>(
        load: () => s.api.get('/packages'),
        builder: (context, data, reload) {
          final list = (data['data'] as List).cast<Map<String, dynamic>>();
          return Screen(title: s.t('packages'), onRefresh: reload, children: [
            for (final p in list)
              Glass(
                onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => SubscribeScreen(package: p))),
                child: Row(children: [
                  SizedBox(width: 60, child: ProductArt(product: p['product'], height: 56)),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Row(children: [Expanded(child: Text(p['name'], style: const TextStyle(fontWeight: FontWeight.w700))), Pill(s.t(p['period']))]),
                      const SizedBox(height: 4),
                      Text('${p['deliveries']} ${s.t('deliveries')} · ${p['quantity_per_delivery']} × ${p['product']?['name'] ?? ''}',
                          style: const TextStyle(fontSize: 12, color: K.muted)),
                      const SizedBox(height: 4),
                      Row(children: [
                        Text('${money(p['price'])} ${s.t('kwd')}', style: const TextStyle(fontWeight: FontWeight.w700, color: K.gulf)),
                        if (p['save_percent'] != null) ...[
                          const SizedBox(width: 8),
                          _SaveBadge('${p['save_percent']}'),
                        ],
                        if (p['old_price'] != null) ...[
                          const SizedBox(width: 8),
                          Text(money(p['old_price']), style: const TextStyle(fontSize: 11, color: K.muted2, decoration: TextDecoration.lineThrough)),
                        ],
                      ]),
                    ]),
                  ),
                ]),
              ),
          ]);
        },
      ),
    );
  }
}

class SubscribeScreen extends StatefulWidget {
  const SubscribeScreen({super.key, required this.package});
  final Map<String, dynamic> package;
  @override
  State<SubscribeScreen> createState() => _SubscribeScreenState();
}

class _SubscribeScreenState extends State<SubscribeScreen> {
  String destination = 'home';
  String method = 'knet';
  bool autoRenew = true;
  bool busy = false;
  List<Map<String, dynamic>> addresses = [];
  Map<String, dynamic>? address;

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    final s = st(context);
    if (!s.loggedIn) return;
    try {
      final r = await s.api.get('/addresses');
      if (!mounted) return;
      setState(() {
        addresses = (r['data'] as List).cast<Map<String, dynamic>>();
        address = addresses.isEmpty ? null : addresses.first;
      });
    } catch (_) {}
  }

  Future<void> subscribe() async {
    final s = st(context);
    if (!s.loggedIn) {
      await Navigator.of(context).pushNamed('/login');
      await load();
      return;
    }
    setState(() => busy = true);
    try {
      final r = await s.api.post('/packages/${widget.package['id']}/subscribe', {
        'destination': destination,
        'address_id': destination == 'home' ? (address?['id']) : null,
        'mosque_id': destination == 'mosque' ? (s.mosque?['id']) : null,
        'payment_method': method,
        'auto_renew': autoRenew,
      });
      if (!mounted) return;
      if (r['payment_url'] != null) await openPayment(context, r['payment_url']);
      await s.refreshUser();
      if (mounted) Navigator.of(context).pushReplacementNamed('/subscriptions');
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    final p = widget.package;
    return Screen(
      title: p['name'],
      showCart: false,
      bottom: BlueButton(label: '${s.t('subscribe')} · ${money(p['price'])} ${s.t('kwd')}', busy: busy, onPressed: subscribe),
      children: [
        Glass(
          tint: true,
          child: Column(children: [
            ProductArt(product: p['product'], height: 90),
            const SizedBox(height: 8),
            Text('${p['deliveries']} ${s.t('deliveries')} · ${p['quantity_per_delivery']} × ${p['product']?['name'] ?? ''}', textAlign: TextAlign.center),
            if ((p['description'] ?? '').toString().isNotEmpty)
              Padding(padding: const EdgeInsets.only(top: 6), child: Text(p['description'], textAlign: TextAlign.center, style: const TextStyle(fontSize: 12, color: K.muted))),
          ]),
        ),
        if (p['mosque_eligible'] == true)
          Glass(
            padding: const EdgeInsets.all(4),
            child: Row(children: [
              for (final d in ['home', 'mosque'])
                Expanded(
                  child: GestureDetector(
                    onTap: () => setState(() => destination = d),
                    child: Container(
                      height: 40,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(color: destination == d ? Colors.white : null, borderRadius: BorderRadius.circular(14)),
                      child: Text(s.t('to_$d'), style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13, color: destination == d ? K.gulf : K.muted2)),
                    ),
                  ),
                ),
            ]),
          ),
        if (destination == 'mosque')
          Glass(
            onTap: () => pickMosque(context),
            child: Row(children: [
              const Icon(Icons.mosque_rounded, color: K.azure),
              const SizedBox(width: 12),
              Expanded(child: Text(s.mosque?['name'] ?? s.t('select_mosque'), style: const TextStyle(fontWeight: FontWeight.w700))),
            ]),
          )
        else if (s.loggedIn)
          ...[
            for (final a in addresses)
              Glass(
                tint: address?['id'] == a['id'],
                onTap: () => setState(() => address = a),
                child: Row(children: [
                  const Icon(Icons.location_on_rounded, color: K.azure),
                  const SizedBox(width: 12),
                  Expanded(child: Text(a['summary'] ?? '', style: const TextStyle(fontSize: 12))),
                ]),
              ),
            if (addresses.isEmpty)
              Glass(
                onTap: () async {
                  await Navigator.of(context).push(MaterialPageRoute(builder: (_) => const AddressForm()));
                  load();
                },
                child: Text(s.t('add_address'), style: const TextStyle(color: K.azure, fontWeight: FontWeight.w700)),
              ),
          ],
        PayMethods(value: method, onChanged: (m) => setState(() => method = m)),
        Glass(
          child: SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: Text(s.t('auto_renew'), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
            value: autoRenew,
            onChanged: (v) => setState(() => autoRenew = v),
          ),
        ),
      ],
    );
  }
}

class SubscriptionsScreen extends StatefulWidget {
  const SubscriptionsScreen({super.key});
  @override
  State<SubscriptionsScreen> createState() => _SubscriptionsScreenState();
}

class _SubscriptionsScreenState extends State<SubscriptionsScreen> {
  int version = 0;
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Scaffold(
      backgroundColor: K.page,
      body: Loader<Map<String, dynamic>>(
        key: ValueKey('subs-$version'),
        load: () => s.api.get('/subscriptions'),
        builder: (context, data, reload) {
          final list = (data['data'] as List).cast<Map<String, dynamic>>();
          return Screen(title: s.t('my_subscriptions'), showCart: false, onRefresh: reload, children: [
            if (list.isEmpty)
              EmptyState(icon: Icons.calendar_month_rounded, text: s.t('no_subscriptions'), action: s.t('packages'), onAction: () => Navigator.of(context).pushNamed('/packages')),
            for (final x in list)
              Glass(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Row(children: [
                    Expanded(child: Text(x['package']?['name'] ?? '', style: const TextStyle(fontWeight: FontWeight.w700))),
                    Pill(x['status'] ?? '', off: x['status'] != 'active'),
                  ]),
                  const SizedBox(height: 6),
                  Text('${s.t('deliveries_left')}: ${x['deliveries_left']} · ${s.t('ends_on')} ${x['ends_at'] ?? ''}', style: const TextStyle(fontSize: 12, color: K.muted)),
                  Text(x['mosque']?['name'] ?? x['address'] ?? '', style: const TextStyle(fontSize: 12, color: K.muted)),
                  SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    dense: true,
                    title: Text(s.t('auto_renew'), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                    value: x['auto_renew'] == true,
                    onChanged: (_) async {
                      await s.api.post('/subscriptions/${x['id']}/toggle-renew');
                      setState(() => version++);
                    },
                  ),
                ]),
              ),
          ]);
        },
      ),
    );
  }
}

class FaqScreen extends StatelessWidget {
  const FaqScreen({super.key});
  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Scaffold(
      backgroundColor: K.page,
      body: Loader<Map<String, dynamic>>(
        load: () => s.api.get('/faq'),
        builder: (context, data, reload) {
          final list = (data['data'] as List).cast<Map<String, dynamic>>();
          return Screen(title: s.t('faq'), showCart: false, children: [
            for (final f in list)
              Glass(
                padding: EdgeInsets.zero,
                child: Theme(
                  data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
                  child: ExpansionTile(
                    iconColor: K.azure,
                    collapsedIconColor: K.azure,
                    title: Text(f['question'], style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                    childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 14),
                    children: [Text(f['answer'] ?? '', style: const TextStyle(color: K.muted, height: 1.6))],
                  ),
                ),
              ),
          ]);
        },
      ),
    );
  }
}
