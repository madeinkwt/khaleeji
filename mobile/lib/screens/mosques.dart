import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../state.dart';
import '../ui.dart';
import 'auth.dart';

Future<void> pickMosque(BuildContext context) async {
  final m = await Navigator.of(context).push<Map<String, dynamic>>(MaterialPageRoute(builder: (_) => const MosquePicker()));
  if (m != null && context.mounted) st(context).setDestination('mosque', mosqueChoice: m);
}

/// Pick an area, then a mosque in it. Text search too.
Future<List<Map<String, dynamic>>> loadAreas(AppState s) async =>
    ((await s.api.get('/areas'))['data'] as List).cast<Map<String, dynamic>>();

Widget areaDropdown(AppState s, List<Map<String, dynamic>> areas, int? value, ValueChanged<int?> onChanged, {bool allowAll = false}) {
  return DropdownButtonFormField<int?>(
    initialValue: value,
    isExpanded: true,
    decoration: InputDecoration(hintText: s.t('area')),
    items: [
      if (allowAll) DropdownMenuItem<int?>(value: null, child: Text(s.t('all_areas'))),
      for (final a in areas) DropdownMenuItem<int?>(value: a['id'] as int, child: Text('${a['name']} · ${a['governorate']}', overflow: TextOverflow.ellipsis)),
    ],
    onChanged: onChanged,
  );
}

class MosquePicker extends StatefulWidget {
  const MosquePicker({super.key});
  @override
  State<MosquePicker> createState() => _MosquePickerState();
}

class _MosquePickerState extends State<MosquePicker> {
  List<Map<String, dynamic>> areas = [];
  List<Map<String, dynamic>>? mosques;
  int? area;
  final q = TextEditingController();

  @override
  void initState() {
    super.initState();
    loadAreas(st(context)).then((a) => mounted ? setState(() => areas = a) : null).catchError((_) => null);
    load();
  }

  Future<void> load() async {
    setState(() => mosques = null);
    try {
      final r = await st(context).api.get('/mosques', {'area_id': area, 'q': q.text});
      if (mounted) setState(() => mosques = (r['data'] as List).cast<Map<String, dynamic>>());
    } catch (e) {
      if (mounted) {
        setState(() => mosques = []);
        toast(context, '$e', error: true);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Screen(title: s.t('select_mosque'), showCart: false, children: [
      areaDropdown(s, areas, area, (v) {
        area = v;
        load();
      }, allowAll: true),
      TextField(
        controller: q,
        textInputAction: TextInputAction.search,
        onSubmitted: (_) => load(),
        decoration: InputDecoration(hintText: s.t('search_mosque'), prefixIcon: const Icon(Icons.search_rounded, color: K.azure)),
      ),
      if (mosques == null)
        const Center(child: CircularProgressIndicator(color: K.azure))
      else if (mosques!.isEmpty)
        EmptyState(icon: Icons.mosque_rounded, text: s.t('no_mosques'))
      else
        Glass(
          padding: EdgeInsets.zero,
          child: Column(children: [
            for (final m in mosques!)
              ListTile(
                leading: const Icon(Icons.mosque_rounded, color: K.azure),
                title: Text(m['name'], style: const TextStyle(fontWeight: FontWeight.w700)),
                subtitle: Text(m['area'] ?? '', style: const TextStyle(color: K.muted, fontSize: 12)),
                trailing: s.mosque?['id'] == m['id'] ? const Icon(Icons.check_circle_rounded, color: K.azure) : null,
                onTap: () => Navigator.of(context).pop(m),
              ),
          ]),
        ),
      Center(
        child: TextButton(
          onPressed: () async {
            if (await requireLogin(context) && context.mounted) {
              Navigator.of(context).push(MaterialPageRoute(builder: (_) => const RequestMosqueScreen()));
            }
          },
          child: Text(s.t('request_mosque'), style: const TextStyle(color: K.azure, fontWeight: FontWeight.w700)),
        ),
      ),
    ]);
  }
}

class RequestMosqueScreen extends StatefulWidget {
  const RequestMosqueScreen({super.key});
  @override
  State<RequestMosqueScreen> createState() => _RequestMosqueScreenState();
}

class _RequestMosqueScreenState extends State<RequestMosqueScreen> {
  final name = TextEditingController(), block = TextEditingController(), street = TextEditingController(), notes = TextEditingController();
  List<Map<String, dynamic>> areas = [];
  int? area;
  bool busy = false;

  @override
  void initState() {
    super.initState();
    loadAreas(st(context)).then((a) => mounted ? setState(() => areas = a) : null).catchError((_) => null);
  }

  Future<void> send() async {
    setState(() => busy = true);
    try {
      final r = await st(context).api.post('/mosque-requests', {
        'mosque_name': name.text, 'area_id': area, 'block': block.text, 'street': street.text, 'notes': notes.text,
      });
      if (!mounted) return;
      toast(context, r['message'] ?? '');
      Navigator.of(context).pop();
    } catch (e) {
      if (mounted) toast(context, '$e', error: true);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Screen(title: s.t('request_mosque'), showCart: false, children: [
      Glass(
        child: Column(children: [
          Field(label: s.t('mosque_name'), controller: name),
          const SizedBox(height: 12),
          areaDropdown(s, areas, area, (v) => setState(() => area = v)),
          const SizedBox(height: 12),
          Row(children: [
            Expanded(child: Field(label: s.t('block'), controller: block)),
            const SizedBox(width: 10),
            Expanded(child: Field(label: s.t('street'), controller: street)),
          ]),
          const SizedBox(height: 12),
          Field(label: s.t('notes'), controller: notes, maxLines: 3),
          const SizedBox(height: 16),
          SizedBox(width: double.infinity, child: BlueButton(label: s.t('send_request'), busy: busy, onPressed: send)),
        ]),
      ),
    ]);
  }
}
