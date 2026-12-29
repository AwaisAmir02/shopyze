<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Client\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ClientUser;
use Illuminate\Http\Request;

/** The appointments, next one first. Their status is that of their order. */
class BookingController extends Controller
{
    use ListsRecords;

    public function index(Request $request)
    {
        $past = $this->filterText($request, 'when') === 'past';
        $person = (int) $this->filterText($request, 'person');

        return view('client.bookings.index', [
            'past' => $past,
            'person' => $person,
            'people' => ClientUser::orderBy('name')->get(['id', 'name']),
            'bookings' => Booking::with('order.customer', 'product')
                ->when($person, fn ($q) => $q->where('client_user_id', $person))
                ->where('ends_at', $past ? '<' : '>=', now())
                ->orderBy('starts_at', $past ? 'desc' : 'asc')->orderBy('id')->paginate(25)->withQueryString(),
        ]);
    }
}
