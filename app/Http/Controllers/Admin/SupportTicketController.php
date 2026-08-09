<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    /**
     * Display all tenants' support tickets.
     */
    public function index(Request $request)
    {
        $query = SupportTicket::with('tenant');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $tickets = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('admin.support.index', compact('tickets'));
    }

    /**
     * Display a single ticket and its reply thread.
     */
    public function show(SupportTicket $ticket)
    {
        $ticket->load(['replies', 'tenant']);
        return view('admin.support.show', compact('ticket'));
    }

    /**
     * Add a reply to a ticket.
     */
    public function reply(Request $request, SupportTicket $ticket)
    {
        $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        $ticket->replies()->create([
            'author_id' => auth('admin')->id(),
            'author_type' => \App\Models\Admin::class,
            'body' => $request->body,
        ]);

        return redirect()->route('admin.support.show', $ticket)->with('success', 'Reply sent.');
    }

    /**
     * Toggle a ticket's open/closed status.
     */
    public function updateStatus(Request $request, SupportTicket $ticket)
    {
        $request->validate([
            'status' => 'required|in:open,closed',
        ]);

        $ticket->update(['status' => $request->status]);

        return redirect()->route('admin.support.show', $ticket)->with('success', 'Ticket status updated.');
    }
}
