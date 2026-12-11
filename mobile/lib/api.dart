import 'dart:convert';

import 'package:http/http.dart' as http;

const String kBaseUrl = String.fromEnvironment('API_BASE', defaultValue: 'https://water.nrunited.com');

class ApiException implements Exception {
  ApiException(this.message, [this.status = 0, this.retryAfter = 0]);
  final String message;
  final int status;
  final int retryAfter;
  @override
  String toString() => message;
}

/// Thin JSON client for /api/v1. Text comes back in [lang].
class Api {
  Api({this.token, this.lang = 'ar'});
  String? token;
  String lang;
  void Function()? onUnauthorized;

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'Accept-Language': lang,
        if (token != null) 'Authorization': 'Bearer $token',
      };

  Uri _uri(String path, [Map<String, dynamic>? query]) {
    final uri = Uri.parse('$kBaseUrl/api/v1$path');
    if (query == null) return uri;
    final q = {for (final e in query.entries) if (e.value != null && '${e.value}'.isNotEmpty) e.key: '${e.value}'};
    return q.isEmpty ? uri : uri.replace(queryParameters: q);
  }

  Future<Map<String, dynamic>> get(String path, [Map<String, dynamic>? query]) async =>
      _handle(await http.get(_uri(path, query), headers: _headers));

  Future<Map<String, dynamic>> post(String path, [Map<String, dynamic>? body]) async =>
      _handle(await http.post(_uri(path), headers: _headers, body: jsonEncode(body ?? {})));

  Future<Map<String, dynamic>> put(String path, Map<String, dynamic> body) async =>
      _handle(await http.put(_uri(path), headers: _headers, body: jsonEncode(body)));

  Future<Map<String, dynamic>> patch(String path, Map<String, dynamic> body) async =>
      _handle(await http.patch(_uri(path), headers: _headers, body: jsonEncode(body)));

  Future<Map<String, dynamic>> delete(String path) async => _handle(await http.delete(_uri(path), headers: _headers));

  Map<String, dynamic> _handle(http.Response r) {
    Map<String, dynamic> data = {};
    try {
      final decoded = jsonDecode(utf8.decode(r.bodyBytes));
      if (decoded is Map<String, dynamic>) data = decoded;
    } catch (_) {}
    if (r.statusCode == 401) {
      onUnauthorized?.call();
    }
    if (r.statusCode >= 400) {
      final errors = data['errors'];
      String msg = data['message']?.toString() ?? 'Error ${r.statusCode}';
      if (errors is Map && errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) msg = first.first.toString();
      }
      final retry = data['retry_after'];
      throw ApiException(msg, r.statusCode, retry is num ? retry.toInt() : 0);
    }
    return data;
  }
}
