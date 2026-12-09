<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    /**
     * Display the tenant's support tickets raised with Shopyze.
     */
    public function index()
    {
        $tickets = SupportTicket::orderBy('created_at', 'desc')->paginate(15);
        return view('client.support.index', compact('tickets'));
    }

    /**
     * Show the form for raising a new ticket.
     */
    public function create()
    {
        return view('client.support.create');
    }

    /**
     * Store a newly raised ticket.
     */
    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $ticket = SupportTicket::create([
            'subject' => $request->subject,
            'message' => $request->message,
            'status' => 'open',
        ]);

        return redirect()->route('client.support.show', $ticket)->with('success', 'Support ticket submitted. GetShopyze will respond shortly.');
    }

    /**
     * Display a single ticket and its reply thread.
     */
    public function show(SupportTicket $ticket)
    {
        $ticket->load('replies');
        return view('client.support.show', compact('ticket'));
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
            'author_id' => auth('client')->id(),
            'author_type' => \App\Models\ClientUser::class,
            'body' => $request->body,
        ]);

        if ($ticket->status === 'closed') {
            $ticket->update(['status' => 'open']);
        }

        return redirect()->route('client.support.show', $ticket)->with('success', 'Reply sent.');
    }
}
