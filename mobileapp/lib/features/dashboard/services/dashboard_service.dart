import '../../../core/network/api_client.dart';

class DashboardService {
  final ApiClient api;
  const DashboardService(this.api);

  Future<Map<String, dynamic>> fetchSummary() => api.get('/dashboard/summary');

  Future<Map<String, dynamic>> fetchLeaves({String status = '', String ksm = '', String search = ''}) {
    return api.get('/dashboard/leaves', query: {
      if (status.isNotEmpty) 'status': status,
      if (ksm.isNotEmpty) 'ksm': ksm,
      if (search.isNotEmpty) 'search': search,
    });
  }

  Future<Map<String, dynamic>> fetchLeaveReports({
    String period = 'all',
    String status = '',
    String ksm = '',
    String search = '',
  }) {
    return api.get('/dashboard/leave-reports', query: {
      'period': period,
      if (status.isNotEmpty) 'status': status,
      if (ksm.isNotEmpty) 'ksm': ksm,
      if (search.isNotEmpty) 'search': search,
    });
  }

  Future<Map<String, dynamic>> fetchJasmed({String status = '', String search = ''}) {
    return api.get('/dashboard/jasmed', query: {
      if (status.isNotEmpty) 'status': status,
      if (search.isNotEmpty) 'search': search,
    });
  }

  Future<Map<String, dynamic>> fetchPatients({String search = ''}) {
    return api.get('/dashboard/patients', query: {
      if (search.isNotEmpty) 'search': search,
    });
  }

  Future<Map<String, dynamic>> fetchVisits({String status = '', String search = ''}) {
    return api.get('/dashboard/visits', query: {
      if (status.isNotEmpty) 'status': status,
      if (search.isNotEmpty) 'search': search,
    });
  }

  Future<Map<String, dynamic>> fetchUsers({String role = '', String search = ''}) {
    return api.get('/dashboard/users', query: {
      if (role.isNotEmpty) 'role': role,
      if (search.isNotEmpty) 'search': search,
    });
  }

  Future<Map<String, dynamic>> fetchRoles() => api.get('/dashboard/roles');
  Future<Map<String, dynamic>> fetchWorkflows() => api.get('/dashboard/workflows');
  Future<Map<String, dynamic>> fetchNotifications() => api.get('/dashboard/notifications');
  Future<Map<String, dynamic>> fetchAuditLogs({String action = '', String search = ''}) {
    return api.get('/dashboard/audit-logs', query: {
      if (action.isNotEmpty) 'action': action,
      if (search.isNotEmpty) 'search': search,
    });
  }

  Future<void> approveLeave(int id) => api.post('/dashboard/leaves/$id/approve');
  Future<void> rejectLeave(int id, String note) => api.post('/dashboard/leaves/$id/reject', body: {'reviewer_note': note});
  Future<void> deleteItem(String endpoint, int id) => api.delete('$endpoint/$id');
  Future<void> restoreUser(int id) => api.post('/dashboard/users/$id/restore');
}
