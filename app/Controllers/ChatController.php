<?php

namespace App\Controllers;

use App\Libraries\NotificationService;
use App\Libraries\UploadService;
use App\Models\ChatModel;

class ChatController extends BaseController
{
    public function index(?int $conversationId = null)
    {
        $uid     = (int) session()->get('user_id');
        $storeId = session()->get('store_id') ? (int) session()->get('store_id') : 0;
        $db      = \Config\Database::connect();

        $builder = $db->table('conversations c')
            ->select('c.*, ss.store_name, ss.logo AS store_logo, ss.user_id AS seller_user_id, u.name AS buyer_name, u.avatar AS buyer_avatar')
            ->join('seller_stores ss', 'ss.id = c.store_id')
            ->join('users u', 'u.id = c.buyer_id')
            ->groupStart()
                ->where('c.buyer_id', $uid);

        if ($storeId > 0) {
            $builder->orWhere('c.store_id', $storeId);
        }
        $builder->groupEnd();

        $conversations = $builder->orderBy('c.last_message_at', 'DESC')->orderBy('c.id', 'DESC')->get()->getResultArray();

        $activeConv = null;
        $chatModel  = new ChatModel();

        if ($conversationId !== null) {
            $auth = $chatModel->authorizeParticipant($conversationId, $uid);
            if (! $auth['authorized']) {
                return redirect()->to('/chat')->with('error', 'Anda tidak memiliki akses ke percakapan tersebut.');
            }
            $activeConv = $auth['conversation'];
        } elseif (! empty($conversations)) {
            $activeConv = $conversations[0];
        }

        return view('buyer/chat', [
            'title'         => 'Pesan & Chat Marketplace',
            'conversations' => $conversations,
            'activeConv'    => $activeConv,
            'currentUserId' => $uid,
        ]);
    }

    public function start()
    {
        $uid       = (int) session()->get('user_id');
        $storeId   = (int) $this->request->getPost('store_id');
        $productId = $this->request->getPost('product_id') ? (int) $this->request->getPost('product_id') : null;

        $db    = \Config\Database::connect();
        $store = $db->table('seller_stores')->where('id', $storeId)->get()->getRowArray();

        if (! $store) {
            return redirect()->back()->with('error', 'Toko tidak ditemukan.');
        }

        if ((int) $store['user_id'] === $uid) {
            return redirect()->to('/chat')->with('info', 'Membuka kotak pesan toko Anda.');
        }

        $conv = $db->table('conversations')
            ->where('buyer_id', $uid)
            ->where('store_id', $storeId)
            ->get()
            ->getRowArray();

        $now = date('Y-m-d H:i:s');
        if (! $conv) {
            $db->table('conversations')->insert([
                'buyer_id'        => $uid,
                'store_id'        => $storeId,
                'product_id'      => $productId,
                'last_message_at' => $now,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $convId = (int) $db->insertID();
        } else {
            $convId = (int) $conv['id'];
        }

        return redirect()->to('/chat/' . $convId);
    }

    public function fetchMessages(int $conversationId)
    {
        $uid       = (int) session()->get('user_id');
        $chatModel = new ChatModel();
        $auth      = $chatModel->authorizeParticipant($conversationId, $uid);

        if (! $auth['authorized']) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses percakapan ditolak.']);
        }

        $db   = \Config\Database::connect();
        $now  = date('Y-m-d H:i:s');
        $role = $auth['participant_role'];

        // Mark opponent messages as read
        $db->table('messages')
            ->where('conversation_id', $conversationId)
            ->where('sender_id !=', $uid)
            ->where('is_read', 0)
            ->update(['is_read' => 1, 'read_at' => $now]);

        if ($role === 'buyer') {
            $db->table('conversations')->where('id', $conversationId)->update(['buyer_unread_count' => 0]);
        } else {
            $db->table('conversations')->where('id', $conversationId)->update(['seller_unread_count' => 0]);
        }

        $messages = $db->table('messages')
            ->where('conversation_id', $conversationId)
            ->orderBy('id', 'ASC')
            ->limit(100)
            ->get()
            ->getResultArray();

        foreach ($messages as &$m) {
            $m['is_mine']        = ((int) $m['sender_id'] === $uid);
            $m['time_formatted'] = date('H:i', strtotime($m['created_at']));
            $m['image_url']      = ! empty($m['attachment_image']) ? media_url($m['attachment_image'], 'product') : null;
        }
        unset($m);

        return $this->response->setJSON([
            'status'   => 'ok',
            'messages' => $messages,
        ]);
    }

    public function sendMessage(int $conversationId)
    {
        $uid       = (int) session()->get('user_id');
        $chatModel = new ChatModel();
        $auth      = $chatModel->authorizeParticipant($conversationId, $uid);

        if (! $auth['authorized']) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses percakapan ditolak.']);
        }

        $text      = trim((string) $this->request->getPost('message_text'));
        $imgPath   = null;
        $imageFile = $this->request->getFile('attachment_image');

        if ($imageFile && $imageFile->isValid() && ! $imageFile->hasMoved()) {
            $up = UploadService::uploadImage($imageFile, 'chats', 3072);
            if (! $up['ok']) {
                return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => $up['error']]);
            }
            $imgPath = $up['path'];
        }

        if ($text === '' && $imgPath === null) {
            return $this->response->setStatusCode(422)->setJSON(['status' => 'error', 'message' => 'Pesan tidak boleh kosong.']);
        }

        $db   = \Config\Database::connect();
        $now  = date('Y-m-d H:i:s');
        $role = $auth['participant_role'];
        $conv = $auth['conversation'];

        $db->table('messages')->insert([
            'conversation_id'  => $conversationId,
            'sender_id'        => $uid,
            'sender_role'      => $role,
            'message_text'     => $text ?: null,
            'attachment_image' => $imgPath,
            'is_read'          => 0,
            'created_at'       => $now,
        ]);

        $preview = $text !== '' ? mb_substr($text, 0, 120) : '[Mengirim Gambar]';

        if ($role === 'buyer') {
            $db->query(
                'UPDATE conversations SET last_message_preview = ?, last_message_at = ?, seller_unread_count = seller_unread_count + 1, updated_at = ? WHERE id = ?',
                [$preview, $now, $now, $conversationId]
            );
            $recipientId = (int) $conv['seller_user_id'];
        } else {
            $db->query(
                'UPDATE conversations SET last_message_preview = ?, last_message_at = ?, buyer_unread_count = buyer_unread_count + 1, updated_at = ? WHERE id = ?',
                [$preview, $now, $now, $conversationId]
            );
            $recipientId = (int) $conv['buyer_id'];
        }

        NotificationService::notify(
            $recipientId,
            'new_chat',
            'Pesan Chat Baru',
            $preview,
            '/chat/' . $conversationId,
            false
        );

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['status' => 'ok']);
        }

        return redirect()->to('/chat/' . $conversationId);
    }
}
