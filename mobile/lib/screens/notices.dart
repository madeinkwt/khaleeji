import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../state.dart';
import '../ui.dart';

class NotificationsScreen extends StatelessWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Loader<Map<String, dynamic>>(
      load: () async {
        final data = await s.api.get('/notifications');
        if (s.loggedIn) {
          try {
            final read = await s.api.post('/notifications/read-all');
            s.setUnread((read['unread'] as num?)?.toInt() ?? 0);
          } catch (_) {}
        }
        return data;
      },
      builder: (context, data, reload) {
        final notes = (data['data'] is List) ? [for (final n in data['data'] as List) if (n is Map) Map<String, dynamic>.from(n)] : <Map<String, dynamic>>[];
        return Screen(title: s.t('notifications'), showCart: false, onRefresh: reload, children: [
          if (notes.isEmpty)
            EmptyState(icon: Icons.notifications_none_rounded, text: s.t('no_notifications'))
          else
            for (final note in notes)
              Glass(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text('${note['title'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w800, color: K.navy)),
                  const SizedBox(height: 4),
                  Text('${note['body'] ?? ''}', style: const TextStyle(color: K.muted, height: 1.45)),
                ]),
              ),
        ]);
      },
    );
  }
}

class TermsScreen extends StatelessWidget {
  const TermsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final s = Provider.of<AppState>(context);
    return Loader<Map<String, dynamic>>(
      load: () => s.api.get('/terms'),
      builder: (context, data, reload) {
        final body = '${data['body'] ?? ''}'.trim();
        return Screen(title: '${data['title'] ?? s.t('terms')}', showCart: false, onRefresh: reload, children: [
          if (body.isEmpty)
            EmptyState(icon: Icons.article_outlined, text: s.t('terms_empty'))
          else
            Glass(child: Text(body, style: const TextStyle(height: 1.7, color: K.ink))),
        ]);
      },
    );
  }
}
