<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Mail\ComplaintAcknowledgedMail;
use App\Mail\NewComplaintMail;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Client grievance tickets. The automatic acknowledgement email is recorded as the acknowledgement. */
class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        return view('complaints.index', [
            'complaints' => $request->user()->complaints()->latest('received_at')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('complaints.create', ['categories' => Complaint::CATEGORIES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Complaint::CATEGORIES))],
            'subject' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
        ]);

        $user = $request->user();

        $complaint = DB::transaction(function () use ($data, $user) {
            $complaint = Complaint::create($data + [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->mobile,
                'source' => 'direct',
                'status' => ComplaintStatus::Received,
                'received_at' => now(),
                'acknowledged_at' => now(),
            ]);

            $complaint->updates()->create([
                'status' => ComplaintStatus::Received,
                'note' => 'Complaint received and acknowledged. Ticket '.$complaint->ticket_no.'.',
                'visible_to_client' => true,
            ]);

            return $complaint;
        });

        Mail::to($user->email)->queue(new ComplaintAcknowledgedMail($complaint));
        Mail::to(config('ra.notify_email'))->queue(new NewComplaintMail($complaint));

        return redirect()->route('complaints.show', $complaint)
            ->with('status', "Your complaint has been registered. Ticket number: {$complaint->ticket_no}.");
    }

    public function show(Complaint $complaint): View
    {
        Gate::authorize('view', $complaint);

        return view('complaints.show', [
            'complaint' => $complaint->load(['updates' => fn ($q) => $q->where('visible_to_client', true)]),
        ]);
    }
}
