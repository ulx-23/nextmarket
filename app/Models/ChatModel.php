<?php

namespace App\Models;

use CodeIgniter\Model;

class ChatModel extends Model
{
    protected $table         = 'conversations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'buyer_id', 'store_id', 'product_id', 'last_message_preview',
        'last_message_at', 'buyer_unread_count', 'seller_unread_count',
    ];

    /**
     * Strict anti-IDOR check: verifies whether userId is either the buyer or the owner of store_id.
     *
     * @return array{authorized: bool, participant_role?: string, conversation?: array<string, mixed>}
     */
    public function authorizeParticipant(int $conversationId, int $userId): array
    {
        $conv = $this->db->table('conversations c')
            ->select('c.*, ss.store_name, ss.slug AS store_slug, ss.logo AS store_logo, ss.user_id AS seller_user_id, u.name AS buyer_name, u.avatar AS buyer_avatar')
            ->join('seller_stores ss', 'ss.id = c.store_id')
            ->join('users u', 'u.id = c.buyer_id')
            ->where('c.id', $conversationId)
            ->get()
            ->getRowArray();

        if (! $conv) {
            return ['authorized' => false];
        }

        if ((int) $conv['buyer_id'] === $userId) {
            return ['authorized' => true, 'participant_role' => 'buyer', 'conversation' => $conv];
        }

        if ((int) $conv['seller_user_id'] === $userId) {
            return ['authorized' => true, 'participant_role' => 'seller', 'conversation' => $conv];
        }

        return ['authorized' => false];
    }
}
