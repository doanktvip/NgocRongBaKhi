package nro.server;

import nro.data.LocalManager;
import nro.repositories.PlayerRepository;
import nro.repositories.AccountRepository;
import lombok.Getter;
import nro.models.map.ItemMap;
import nro.models.player.Player;
import nro.network.SessionManager;
import nro.interfaces.ISession;
import nro.network.MySession;
import nro.services.Service;
import nro.services.map.ChangeMapService;
import nro.services.shenron.SummonDragon;
import nro.services.func.TransactionService;
import nro.services.dungeon.NgocRongNamecService;
import nro.utils.Functions;
import nro.utils.Logger;
import java.sql.Timestamp;
import java.util.ArrayList;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.CopyOnWriteArrayList;
import java.util.concurrent.Executors;
import nro.services.shenron.SummonDragonNamek;

/**
 *
 * @author By Mr Blue
 * 
 */

public class Client implements Runnable {

    private static Client instance;

    private final Map<Long, Player> players_id = new ConcurrentHashMap<>();
    private final Map<Integer, Player> players_userId = new ConcurrentHashMap<>();
    private final Map<String, Player> players_name = new ConcurrentHashMap<>();
    @Getter
    private final List<Player> players = new CopyOnWriteArrayList<>();

    private Client() {
        Executors.newSingleThreadExecutor().submit(this, "Update Client");
    }

    public static Client gI() {
        if (instance == null) {
            instance = new Client();
        }
        return instance;
    }

    public synchronized void put(Player player) {
        if (player == null) {
            return;
        }
        this.players_id.put(player.id, player);
        if (player.name != null) {
            this.players_name.put(player.name, player);
        }
        if (player.getSession() != null) {
            this.players_userId.put(player.getSession().userId, player);
        }
        if (!players.contains(player)) {
            this.players.add(player);
        }
    }

    private void remove(MySession session) {
        if (session.player != null) {
            this.remove(session.player);
            session.player.dispose();
        }
        if (session.joinedGame) {
            session.joinedGame = false;
            AccountRepository.gI().updateLastTimeLogout(session.userId);
        }
        ServerManager.gI().disconnect(session);
    }

    private synchronized void remove(Player player) {
        if (player == null) {
            return;
        }
        this.players_id.remove(player.id);
        if (player.name != null) {
            this.players_name.remove(player.name);
        }
        if (player.getSession() != null) {
            this.players_userId.remove(player.getSession().userId);
        }
        this.players.remove(player);
        if (!player.beforeDispose) {
            player.beforeDispose = true;
            player.mapIdBeforeLogout = player.zone.map.mapId;
            if (player.idNRNM != -1) {
                ItemMap itemMap = new ItemMap(player.zone, player.idNRNM, 1, player.location.x, player.location.y, -1);
                Service.gI().dropItemMap(player.zone, itemMap);
                NgocRongNamecService.gI().pNrNamec[player.idNRNM - 353] = "";
                NgocRongNamecService.gI().idpNrNamec[player.idNRNM - 353] = -1;
                player.idNRNM = -1;
            }
            ChangeMapService.gI().exitMap(player);
            TransactionService.gI().cancelTrade(player);
            if (player.clan != null) {
                player.clan.removeMemberOnline(null, player);
            }
            if (SummonDragon.gI().playerSummonShenron != null
                    && SummonDragon.gI().playerSummonShenron.id == player.id) {
                SummonDragon.gI().isPlayerDisconnect = true;
            }
            if (SummonDragonNamek.gI().playerSummonShenron != null
                    && SummonDragonNamek.gI().playerSummonShenron.id == player.id) {
                SummonDragonNamek.gI().isPlayerDisconnect = true;
            }
            if (player.shenronEvent != null) {
                player.shenronEvent.isPlayerDisconnect = true;
            }
            if (player.mobMe != null) {
                player.mobMe.mobMeDie();
            }
            if (player.pet != null) {
                if (player.pet.mobMe != null) {
                    player.pet.mobMe.mobMeDie();
                }
                ChangeMapService.gI().exitMap(player.pet);
            }
        }
        PlayerRepository.updatePlayer(player);
    }

    public void kickSession(MySession session) {
        if (session != null) {
            this.remove(session);
            session.disconnect();
        }
    }

    public Player getPlayer(long playerId) {
        return this.players_id.get(playerId);
    }

    public Player getPlayerByUser(int userId) {
        return this.players_userId.get(userId);
    }

    public Player getPlayer(String name) {
        return this.players_name.get(name);
    }

    public void close() {
        Logger.log(Logger.YELLOW, "BEGIN KICK OUT SESSION " + players.size() + "\n");
        for (Player pl : players) {
            if (pl != null && pl.getSession() != null) {
                this.kickSession(pl.getSession());
            }
        }
        Logger.success("SUCCESSFUL\n");
    }

    private void update() {
        for (int i = SessionManager.gI().getSessions().size() - 1; i >= 0; i--) {
            ISession s = SessionManager.gI().getSessions().get(i);
            MySession session = (MySession) s;
            if (session == null) {
                SessionManager.gI().getSessions().remove(i);
                continue;
            }
            if (session.timeWait > 0) {
                session.timeWait--;
                if (session.timeWait == 0) {
                    kickSession(session);
                }
            }
        }
    }

    public Player getPlayerByID(int playerId) {
        Player p = this.players_id.get((long) playerId);
        if (p != null) {
            return p;
        }
        for (Player player : players) {
            if (player != null && player.id == playerId) {
                return player;
            }
        }
        return null;
    }

    @Override
    public void run() {
        while (ServerManager.isRunning) {
            long st = System.currentTimeMillis();
            try {
                update();
            } catch (Exception e) {
                e.printStackTrace();
            }
            Functions.sleep(Math.max(1000 - (System.currentTimeMillis() - st), 10));
        }
    }

}
