<?php

namespace App\Controllers;

class AuditLogController extends BaseController
{
    public function index()
    {
        $db   = db_connect();
        $logs = $db->table('pdpa_audit_logs l')->select('l.*, u.full_name, u.role')
            ->join('users u', 'u.id = l.user_id', 'left')->orderBy('l.id', 'DESC')->limit(300)->get()->getResultArray();
        $stats = $db->table('pdpa_audit_logs')->select('action_type, COUNT(*) c')->groupBy('action_type')->orderBy('c', 'DESC')->get()->getResultArray();

        return view('audit/index', ['logs' => $logs, 'stats' => $stats, 'nav' => 'audit', 'title' => 'PDPA Audit Log']);
    }
}
