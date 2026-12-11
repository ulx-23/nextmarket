<?= $this->extend(has_role('seller') ? 'layouts/seller' : 'layouts/main') ?>

<?= $this->section('content') ?>
<div class="<?= has_role('seller') ? '' : 'container' ?>">
    <div class="nm-card overflow-hidden">
        <div class="row g-0" style="min-height: 560px;">
            <!-- Left: Conversation Thread List -->
            <div class="col-md-4 border-end bg-white">
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-light">
                    <span class="fw-bold small"><i class="bi bi-chat-dots-fill text-nm-primary me-2"></i>Kotak Pesan Chat</span>
                    <span class="nm-badge nm-badge-neutral"><?= count($conversations) ?></span>
                </div>
                <div class="list-group list-group-flush">
                    <?php if (empty($conversations)): ?>
                        <div class="p-4 text-center text-muted small">
                            <i class="bi bi-chat-square-dots fs-3 d-block mb-2"></i>
                            Belum ada percakapan aktif.
                        </div>
                    <?php else: foreach ($conversations as $c):
                        $isBuyerSide = ((int) $c['buyer_id'] === (int) $currentUserId);
                        $partnerName = $isBuyerSide ? $c['store_name'] : $c['buyer_name'];
                        $unread      = $isBuyerSide ? (int) $c['buyer_unread_count'] : (int) $c['seller_unread_count'];
                        $isActive    = ($activeConv && (int) $activeConv['id'] === (int) $c['id']);
                    ?>
                        <a href="<?= base_url('chat/' . (int) $c['id']) ?>"
                           class="list-group-item list-group-item-action p-3 border-bottom d-flex align-items-center gap-3 <?= $isActive ? 'bg-nm-primary-soft' : '' ?>">
                            <img src="<?= esc(media_url(null, $isBuyerSide ? 'store' : 'avatar', $partnerName), 'attr') ?>" alt="" width="40" height="40" class="rounded-circle border flex-shrink-0">
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="small text-dark text-truncate"><?= esc($partnerName) ?></strong>
                                    <?php if ($unread > 0): ?><span class="badge rounded-pill bg-nm-primary"><?= $unread ?></span><?php endif; ?>
                                </div>
                                <div class="small text-muted text-truncate" style="font-size: 0.78rem;">
                                    <?= esc($c['last_message_preview'] ?: 'Mulai percakapan...') ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- Right: Active Messenger Pane -->
            <div class="col-md-8 d-flex flex-column bg-white">
                <?php if (! $activeConv): ?>
                    <div class="m-auto text-center p-5 text-muted">
                        <div class="nm-cat-icon mx-auto mb-3" style="width: 64px; height: 64px; font-size: 1.75rem;">
                            <i class="bi bi-chat-heart"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">NEXTMARKET Chat Messenger</h6>
                        <p class="small mb-0" style="max-width: 340px;">Pilih percakapan di daftar sebelah kiri atau klik tombol <strong>Chat Penjual</strong> pada halaman produk.</p>
                    </div>
                <?php else:
                    $isBuyerView  = ((int) $activeConv['buyer_id'] === (int) $currentUserId);
                    $partnerTitle = $isBuyerView ? $activeConv['store_name'] : ('Pembeli: ' . $activeConv['buyer_name']);
                ?>
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white">
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?= esc(media_url(null, $isBuyerView ? 'store' : 'avatar', $partnerTitle), 'attr') ?>" alt="" width="36" height="36" class="rounded-circle border">
                            <div>
                                <div class="fw-bold small text-dark"><?= esc($partnerTitle) ?></div>
                                <div class="text-success" style="font-size: 0.71rem;"><i class="bi bi-circle-fill me-1" style="font-size: 0.45rem;"></i>Percakapan Terenkripsi</div>
                            </div>
                        </div>
                        <span class="nm-badge nm-badge-success">Online</span>
                    </div>

                    <div id="nmChatBox" class="nm-chat-messages flex-grow-1"></div>

                    <form id="nmChatForm" class="p-3 border-top bg-white d-flex gap-2 align-items-center" enctype="multipart/form-data">
                        <label class="btn btn-nm-ghost btn-sm mb-0 px-2 py-2" title="Lampirkan Gambar">
                            <i class="bi bi-image text-nm-primary"></i>
                            <input type="file" name="attachment_image" id="nmChatImage" accept="image/*" class="d-none">
                        </label>
                        <input type="text" name="message_text" id="nmChatInput" class="form-control form-control-sm py-2" placeholder="Tulis pesan untuk penjual..." autocomplete="off">
                        <button type="submit" class="btn btn-nm-primary btn-sm px-3 py-2">
                            <i class="bi bi-send-fill"></i>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($activeConv): ?>
<script>
const activeConvId = <?= (int) $activeConv['id'] ?>;
const chatBox = document.getElementById('nmChatBox');

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}

async function loadMessages() {
    const res = await NextMarket.request(`/api/chat/${activeConvId}/messages`);
    if (res.status === 'ok') {
        let html = '';
        res.messages.forEach((m) => {
            const cls = m.is_mine ? 'mine' : 'theirs';
            const imgHtml = m.image_url ? `<div class="mb-2"><a href="${m.image_url}" target="_blank"><img src="${m.image_url}" class="rounded-3 img-fluid" style="max-height:160px;"></a></div>` : '';
            const txtHtml = m.message_text ? `<div>${escapeHtml(m.message_text)}</div>` : '';
            html += `<div class="nm-chat-bubble ${cls}">${imgHtml}${txtHtml}<div class="text-end opacity-75 mt-1" style="font-size:0.68rem;">${m.time_formatted}</div></div>`;
        });
        chatBox.innerHTML = html || '<div class="text-center text-muted small py-5">Belum ada pesan. Kirim sapaan pertama sekarang!</div>';
        chatBox.scrollTop = chatBox.scrollHeight;
    }
}

document.getElementById('nmChatForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await NextMarket.request(`/api/chat/${activeConvId}/send`, { method: 'POST', body: fd });
    if (res.status === 'ok') {
        document.getElementById('nmChatInput').value = '';
        document.getElementById('nmChatImage').value = '';
        loadMessages();
    } else if (res.message) {
        NextMarket.showToast(res.message, 'danger');
    }
});

loadMessages();
setInterval(loadMessages, 4000);
</script>
<?php endif; ?>
<?= $this->endSection() ?>
