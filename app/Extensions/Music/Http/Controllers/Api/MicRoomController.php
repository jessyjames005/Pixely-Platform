<?php

declare(strict_types=1);

namespace App\Extensions\Music\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Short-lived rooms linking phones (microphones) to the karaoke screen.
 * Only counters travel, never audio. One cache key per seat avoids races.
 */
final class MicRoomController extends Controller
{
    private const SEATS = 4;

    private const TTL = 7200;

    public function create(): JsonResponse
    {
        do {
            $code = Str::upper(Str::random(6));
            $token = Str::random(40);
        } while (! Cache::add($this->key($code), ['token' => $token, 'status' => 'waiting'], self::TTL));

        return response()->json(['data' => ['code' => $code, 'token' => $token]], 201);
    }

    public function join(Request $request, string $code): JsonResponse
    {
        $name = $request->validate(['name' => ['required', 'string', 'max:30']])['name'];
        $this->room($code);

        for ($seat = 1; $seat <= self::SEATS; $seat++) {
            $player = ['name' => $name, 'token' => Str::random(40), 'voiced' => 0, 'steady' => 0];
            if (Cache::add($this->key($code, $seat), $player, self::TTL)) {
                return response()->json(['data' => ['seat' => $seat, 'token' => $player['token']]], 201);
            }
        }

        return response()->json(['code' => 'room_full'], 409);
    }

    /** A phone reports its running totals and learns the game status. */
    public function voice(Request $request, string $code): JsonResponse
    {
        $data = $request->validate([
            'seat' => ['required', 'integer', 'between:1,' . self::SEATS],
            'token' => ['required', 'string'],
            'voiced' => ['required', 'integer', 'min:0', 'max:100000'],
            'steady' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);
        $room = $this->room($code);
        $key = $this->key($code, (int) $data['seat']);
        $player = Cache::get($key);
        abort_unless(is_array($player) && hash_equals($player['token'], $data['token']), 403);

        Cache::put($key, ['voiced' => (int) $data['voiced'], 'steady' => (int) $data['steady']] + $player, self::TTL);

        return response()->json(['data' => ['status' => $room['status']]]);
    }

    /** The screen sets the status and reads the players. */
    public function sync(Request $request, string $code): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'status' => ['required', 'in:waiting,singing,over'],
        ]);
        $room = $this->room($code);
        abort_unless(hash_equals($room['token'], $data['token']), 403);
        Cache::put($this->key($code), ['status' => $data['status']] + $room, self::TTL);

        $players = [];
        for ($seat = 1; $seat <= self::SEATS; $seat++) {
            if (is_array($player = Cache::get($this->key($code, $seat)))) {
                $players[] = ['seat' => $seat, 'name' => $player['name'], 'voiced' => $player['voiced'], 'steady' => $player['steady']];
            }
        }

        return response()->json(['data' => ['players' => $players]]);
    }

    private function room(string $code): array
    {
        $room = Cache::get($this->key($code));
        abort_unless(is_array($room), 404);

        return $room;
    }

    private function key(string $code, int $seat = 0): string
    {
        return 'music:mic:' . Str::upper($code) . ':' . $seat;
    }
}
