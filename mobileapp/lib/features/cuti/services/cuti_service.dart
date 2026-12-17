import '../../../core/network/api_client.dart';
import '../models/cuti_models.dart';

class CutiService {
  final ApiClient api;
  const CutiService(this.api);

  Future<LeaveListResponse> fetchLeaves({String status = '', String search = ''}) async {
    final res = await api.get('/doctor/leaves', query: {
      if (status.isNotEmpty) 'status': status,
      if (search.isNotEmpty) 'search': search,
    });
    return LeaveListResponse.fromJson(res);
  }

  Future<List<dynamic>> fetchReplacementDoctors() async {
    final res = await api.get('/doctor/leaves/replacement-doctors');
    return (res['data'] as List<dynamic>?) ?? const [];
  }

  Future<void> submitLeave(LeaveSubmitRequest request) async {
    await api.post('/doctor/leaves', body: request.toJson());
  }

  Future<void> cancelLeave(int id, String reason) async {
    await api.delete('/doctor/leaves/$id/cancel', body: {'cancel_reason': reason});
  }
}
