<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Availability;
use App\Services\Scheduling\IcsFeed;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $hours = $user->availabilities()->orderBy('start_time')->get()->groupBy('weekday');

        return Inertia::render('Settings/Profile', [
            'user' => $user->only(['id', 'name', 'email', 'locale', 'calendar_ics_url', 'caldav_url', 'caldav_username']),
            'hasCaldavPassword' => filled($user->caldav_password),
            'hours' => $hours->map(fn ($rows) => $rows->map(fn ($row) => ['start_time' => substr($row->start_time, 0, 5), 'end_time' => substr($row->end_time, 0, 5)])->values())->all(),
            'feedUrl' => $user->calendar_token ? route('calendar.feed', $user->calendar_token) : null,
            'newToken' => session('new_token'),
            'locales' => config('talenthub.locales'),
            'referrals' => [
                'link' => route('career.index', app('company')->slug).'?ref='.$user->id,
                'applications' => Application::where('referrer_id', $user->id)->count(),
                'hires' => Application::where('referrer_id', $user->id)->where('status', 'hired')->count(),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'locale' => 'required|in:'.implode(',', array_keys(config('talenthub.locales'))),
            'calendar_ics_url' => 'nullable|url|max:500',
            'caldav_url' => 'nullable|url|max:500',
            'caldav_username' => 'nullable|string|max:120',
            'caldav_password' => 'nullable|string|max:200',
            'password' => 'nullable|string|min:10|confirmed',
            'hours' => 'nullable|array',
        ]);

        if (! empty($data['calendar_ics_url']) && ! app(IcsFeed::class)->isSafeUrl($data['calendar_ics_url'])) {
            return back()->withInput()->withErrors(['calendar_ics_url' => __('Le lien doit être en https et accessible publiquement.')]);
        }

        if (! empty($data['caldav_url']) && ! app(IcsFeed::class)->isSafeUrl($data['caldav_url'])) {
            return back()->withInput()->withErrors(['caldav_url' => __('Le lien doit être en https et accessible publiquement.')]);
        }

        $user = $request->user();
        $user->fill(['name' => $data['name'], 'locale' => $data['locale'], 'calendar_ics_url' => $data['calendar_ics_url'] ?? null,
            'caldav_url' => $data['caldav_url'] ?? null, 'caldav_username' => $data['caldav_username'] ?? null]);
        if (! empty($data['caldav_password'])) {
            $user->caldav_password = $data['caldav_password'];
        }
        if (empty($data['caldav_url'])) {
            $user->caldav_password = null;
        }
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        if (! $user->calendar_token) {
            $user->calendar_token = Str::random(40);
        }
        $user->save();
        session(['locale' => $user->locale]);

        // Horaires : deux plages possibles par jour (matin et après-midi, par exemple).
        $user->availabilities()->delete();
        foreach ($data['hours'] ?? [] as $weekday => $ranges) {
            foreach ($ranges as $range) {
                $from = $range['start'] ?? null;
                $to = $range['end'] ?? null;
                if ($from && $to && preg_match('/^\d{2}:\d{2}$/', $from) && preg_match('/^\d{2}:\d{2}$/', $to) && $to > $from && $weekday >= 1 && $weekday <= 7) {
                    Availability::create(['user_id' => $user->id, 'weekday' => (int) $weekday, 'start_time' => $from, 'end_time' => $to]);
                }
            }
        }

        return back()->with('ok', __('Profil et disponibilités enregistrés.'));
    }

    public function token(Request $request)
    {
        $plain = Str::random(48);
        $request->user()->update([
            'api_token_hash' => hash('sha256', $plain),
            'api_token_expires_at' => now()->addDays(90),
        ]);

        return redirect()->route('profile.edit')->with('new_token', $plain);
    }
}
