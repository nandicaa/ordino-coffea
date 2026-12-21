<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    protected $fillable = [
        'sender_key', 'nickname', 'role_label', 'room', 'thread_key', 'visible_to', 'topic', 'body', 'edited_at',
        'reply_to_id', 'reactions', 'source', 'delivery_status', 'tcp_synced',
    ];

    protected $casts = [
        'reactions' => 'array',
        'tcp_synced' => 'boolean',
        'edited_at' => 'datetime',
    ];

    /** Pesan yang boleh dilihat penonton ini: pesan umum, atau pesan privat bot milik penonton sendiri. */
    public function scopeVisibleFor($q, string $viewerKey)
    {
        return $q->where(fn ($w) => $w->whereNull('visible_to')->orWhere('visible_to', $viewerKey));
    }

    public function replyTo()
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    /** Format payload JSON bersih untuk frontend Barista Lounge. */
    public function toLoungeArray(string $viewerKey = '', bool $isAdmin = false): array
    {
        $rawReactions = is_array($this->reactions) ? $this->reactions : [];
        $reactions = [];
        foreach ($rawReactions as $emoji => $keys) {
            $list = is_array($keys) ? array_values(array_unique($keys)) : [];
            if (count($list) > 0) {
                $reactions[$emoji] = [
                    'count' => count($list),
                    'mine' => $viewerKey !== '' && in_array($viewerKey, $list, true),
                ];
            }
        }

        $isMine = $viewerKey !== '' && $this->sender_key === $viewerKey;
        $isUserMsg = ! in_array($this->source, ['system', 'bot'], true);

        return [
            'id' => $this->id,
            'sender_key' => $this->sender_key,
            'mine' => $isMine,
            'can_edit' => $isUserMsg && $isMine,
            'can_delete' => $isUserMsg && ($isMine || $isAdmin),
            'edited' => $this->edited_at !== null,
            'nickname' => $this->nickname,
            'role_label' => $this->role_label,
            'room' => $this->room ?: 'umum',
            'thread_key' => $this->thread_key,
            'topic' => $this->topic,
            'body' => $this->body,
            'source' => $this->source,
            'delivery_status' => $this->delivery_status,
            'tcp_synced' => (bool) $this->tcp_synced,
            'time' => $this->created_at?->format('H:i') ?? now()->format('H:i'),
            'date' => $this->created_at?->format('d/m/Y') ?? now()->format('d/m/Y'),
            'reply_to' => $this->replyTo ? [
                'id' => $this->replyTo->id,
                'nickname' => $this->replyTo->nickname,
                'role_label' => $this->replyTo->role_label,
                'body' => mb_strimwidth($this->replyTo->body, 0, 90, '…'),
            ] : null,
            'reactions' => $reactions,
            'is_bot' => $this->source === 'bot',
            'only_me' => $this->visible_to !== null,
        ];
    }
}
