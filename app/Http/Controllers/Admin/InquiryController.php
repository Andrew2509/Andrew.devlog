<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $query = Inquiry::with('serviceCategory');

        if (in_array($status, ['new', 'read'], true)) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('service_name', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $inquiries = $query->latest()->paginate(15)->withQueryString();

        $totalCount = Inquiry::count();
        $newCount = Inquiry::where('status', 'new')->count();
        $readCount = max(0, $totalCount - $newCount);

        return view('admin.inquiries.index', compact('inquiries', 'status', 'totalCount', 'newCount', 'readCount'));
    }

    public function show(Inquiry $inquiry)
    {
        $inquiry->load('serviceCategory');

        if ($inquiry->status === 'new') {
            $inquiry->update(['status' => 'read']);
        }

        return view('admin.inquiries.show', compact('inquiry'));
    }

    public function destroy(Inquiry $inquiry)
    {
        $inquiry->delete();
        return redirect()->route('admin.inquiries.index')->with('success', 'Pesan berhasil dihapus.');
    }
}
