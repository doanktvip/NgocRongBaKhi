package nro.network;

import java.net.Socket;

import nro.models.player.Player;
import nro.services.AuthService;
import nro.server.Controller;
import nro.data.DataGame;
import nro.repositories.PlayerRepository;
import nro.models.item.Item;
import java.io.IOException;
import nro.network.Message;
import nro.server.Client;
import nro.server.Maintenance;
import nro.server.Manager;
import nro.models.player.system.AntiLogin;
import nro.services.Service;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.TimeUnit;
import nro.shared.concurrency.GameScheduler;

public class MySession extends Session {

    private static final long ANTILOGIN_TTL_MS = 30 * 60_000L;
    private static final Map<String, AntiLogin> ANTILOGIN = new ConcurrentHashMap<>();

    static {
        GameScheduler.gI().scheduleAtFixedRate(() -> {
            long now = System.currentTimeMillis();
            ANTILOGIN.entrySet().removeIf(entry -> (now - entry.getValue().lastAccessTime) > ANTILOGIN_TTL_MS);
        }, 10, 10, TimeUnit.MINUTES);
    }
    public Player player;

    public byte timeWait = 100;
    public boolean sentKey;

    public static final byte[] KEYS = {0};
    public byte curR, curW;

    public String ipAddress;
    public boolean isAdmin;
    public String pinHash;
    public boolean pinUnlocked;
    public int userId;

    public boolean isPinLocked() {
        return this.pinHash != null && !this.pinHash.isEmpty() && !this.pinUnlocked;
    }
    public String uu;
    public String pp;

    public int typeClient;
    public byte zoomLevel;

    public long lastTimeLogout;
    public boolean joinedGame;

    public long lastTimeReadMessage;

    public boolean actived;

    public boolean check;

    public int goldBar;
    public long gold;
    public int eventPoint;
    public List<Item> itemsReward;
    public String dataReward;
    public boolean is_gift_box;
    public double bdPlayer;

    public int version;
    public int vnd;
    public int tongnap;
    public int vip;
    public int luotquay;

    public boolean finishUpdate;

    public MySession(Socket socket) {
        super(socket);
        ipAddress = socket.getInetAddress().getHostAddress();
    }

    @Override
    public void sendKey() throws Exception {
        super.sendKey();
        this.startSend();
    }

    public void sendSessionKey() {
        Message msg = new Message(-27);
        try {
            msg.writer().writeByte(KEYS.length);
            msg.writer().writeByte(KEYS[0]);
            for (int i = 1; i < KEYS.length; i++) {
                msg.writer().writeByte(KEYS[i] ^ KEYS[i - 1]);
            }
            this.sendMessage(msg);
            msg.cleanup();
            sentKey = true;
        } catch (IOException e) {
            Logger.error("Failed to send session key to session: " + this.getID() + " - " + e.getMessage());
        }
    }

    public void login(String username, String password) {
        AntiLogin al = ANTILOGIN.computeIfAbsent(this.ipAddress, k -> new AntiLogin());
        if (!al.canLogin()) {
            Service.gI().sendThongBaoOK(this, al.getNotifyCannotLogin());
            return;
        }

        if (Manager.LOCAL) {
            Service.gI().sendThongBaoOK(this, "Server này chỉ để lưu dữ liệu\nVui lòng qua server khác");
            return;
        }
        if (Maintenance.isRunning) {
            Service.gI().sendThongBaoOK(this, "Server đang trong thời gian bảo trì, vui lòng quay lại sau");
            return;
        }
        AuthService.gI().login(this, username, password, al);
    }
}
