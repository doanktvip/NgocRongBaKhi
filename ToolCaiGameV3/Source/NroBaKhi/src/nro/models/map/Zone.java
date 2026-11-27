package nro.models.map;

import nro.consts.ConstTask;
import nro.models.boss.Boss;
import nro.models.boss.BossID;
import nro.models.item.Item;
import nro.models.mob.Mob;
import nro.models.npc.Npc;
import nro.services.map.NpcManager;
import nro.models.player.Player;
import nro.protocol.presenter.ZonePresenter;
import nro.models.boss.luyen_tap_tu_dong.TrainingBoss;
import nro.consts.ConstMob;
import nro.services.map.ItemMapService;
import nro.services.ItemService;
import nro.services.map.MapService;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.TaskService;
import nro.services.InventoryService;
import nro.utils.FileIO;
import nro.utils.Logger;
import nro.utils.Util;
import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.CopyOnWriteArrayList;
import java.util.concurrent.atomic.AtomicInteger;
import lombok.Getter;
import lombok.Setter;
import nro.models.bot.BotAttackplayer;
import nro.models.mob.bigboss.GauTuongCuop;
import nro.models.npc.*;
import nro.models.player.Pet;

public class Zone {

    public static final byte PLAYERS_TIEU_CHUAN_TRONG_MAP = 7;
    public final List<BotAttackplayer> bots = new CopyOnWriteArrayList<>();

    public int countItemAppeaerd = 0;
    private final AtomicInteger itemIdGenerator = new AtomicInteger(0);

    public int nextItemMapId() {
        int nextId = itemIdGenerator.updateAndGet(curr -> (curr >= 2_000_000_000) ? 1 : curr + 1);
        this.countItemAppeaerd = nextId;
        return nextId;
    }

    public Map map;
    public int zoneId;
    public int maxPlayer;
    public int shenronType = -1;

    @Getter
    private final List<Player> nonInteractiveNPCs; //npc
    @Getter
    private final List<Player> humanoids; //player, boss, pet
    @Getter
    private final List<Player> notBosses; //player, pet
    @Getter
    public final List<Player> players; //player
    @Getter
    private final List<Player> bosses; //boss
    private final List<Player> pets; //pet

    public final List<Mob> mobs;
    public final List<ItemMap> items;

    public long lastTimeDropBlackBall;
    public boolean finishBlackBallWar;
    public boolean finishMapMaBu;

    public boolean isbulon1Alive = true;
    public boolean isbulon2Alive = true;
    public boolean isTUTAlive = true;
    public boolean isGoldenFriezaAlive;

    public boolean isCompeting;
    public String rankName1;
    public String rankName2;
    public int rank1;
    public int rank2;

    public List<TrapMap> trapMaps;
    public List<MaBuHold> maBuHolds;

    @Setter
    @Getter
    public Player Npc;
    public int mapId;
    private int nextMobId = 1000;

    public boolean isFullPlayer() {
        return this.players.size() >= this.maxPlayer;
    }

    public void addBot(BotAttackplayer bot) {
        if (bot == null) {
            return;
        }

        synchronized (bots) {
            if (!bots.contains(bot)) {
                bots.add(bot);
                bot.zone = this;
            }
        }

        for (Player player : players) {
            if (player != null && !player.isDie() && player.session != null) {
                Service.gI().sendAppear(bot, player);
            }
        }
    }

    public List<BotAttackplayer> getBots() {
        synchronized (bots) {
            return new ArrayList<>(bots);
        }
    }

    public void removeBot(BotAttackplayer bot) {
        if (bot == null) {
            return;
        }

        synchronized (bots) {
            bots.remove(bot);
        }

        for (Player player : players) {
            if (player != null) {
                Service.gI().sendDisappear(bot, player);
            }
        }
    }

    private void udMob() {
        for (int i = this.mobs.size() - 1; i >= 0; i--) {
            try {
                mobs.get(i).update();
            } catch (Exception e) {
                Logger.logException(Zone.class, e, "Lỗi update mobs");
            }
        }
    }

    private void udNonInteractiveNPC() {
        if (nonInteractiveNPCs.isEmpty()) {
            return;
        }
        try {
            for (Player pl : nonInteractiveNPCs) {
                if (pl != null && pl.zone != null) {
                    pl.update();
                }
            }
        } catch (Exception e) {
            Logger.logException(Zone.class, e, "Lỗi update non-interactive NPCs");
        }
    }

    private void udItem() {
        if (this.items.isEmpty()) {
            return;
        }
        try {
            for (ItemMap item : this.items) {
                try {
                    if (item != null && item.itemTemplate != null) {
                        item.update();
                    } else if (item != null) {
                        this.items.remove(item);
                    }
                } catch (Exception e) {
                    Logger.logException(Zone.class, e, "Lỗi item");
                }
            }
        } catch (Exception e) {
            Logger.logException(Zone.class, e, "Lỗi update items");
        }

    }

    public void update() {
        udMob();
        udItem();
        udPlayer();
        udNonInteractiveNPC();
    }

    public Zone(Map map, int zoneId, int maxPlayer) {
        this.map = map;
        this.zoneId = zoneId;
        this.maxPlayer = maxPlayer;
        this.nonInteractiveNPCs = new CopyOnWriteArrayList<>();
        this.humanoids = new CopyOnWriteArrayList<>();
        this.notBosses = new CopyOnWriteArrayList<>();
        this.players = new CopyOnWriteArrayList<>();
        this.bosses = new CopyOnWriteArrayList<>();
        this.pets = new CopyOnWriteArrayList<>();
        this.mobs = new CopyOnWriteArrayList<>();
        this.items = new CopyOnWriteArrayList<>();
        this.trapMaps = new CopyOnWriteArrayList<>();
        this.maBuHolds = new CopyOnWriteArrayList<>();
        if (map != null && map.mapId == 128) {
            for (int slot = 0; slot < 4; slot++) {
                this.maBuHolds.add(new MaBuHold(slot, null));
            }
        }
    }

    public int getNumOfPlayers() {
        return this.players.size();
    }

    public int getNumOfBosses() {
        return this.bosses.size();
    }

    public boolean isBossCanJoin(Boss boss) {
        for (Player b : this.bosses) {
            if (b.id == boss.id) {
                return false;
            }
        }
        return true;
    }

    public void addPlayer(Player player) {
        if (player != null) {
            if (!this.humanoids.contains(player)) {
                this.humanoids.add(player);
            }

            if (player instanceof NonInteractiveNPC) {
                this.nonInteractiveNPCs.add(player);
            }

            if (!player.isBoss && !this.notBosses.contains(player) && !player.isNewPet && !(player instanceof NonInteractiveNPC)) {
                this.notBosses.add(player);
            }

            if (!player.isBoss && !player.isNewPet && !player.isPet && !this.players.contains(player) && !(player instanceof NonInteractiveNPC)) {
                this.players.add(player);
            }

            if (player.isBoss) {
                this.bosses.add(player);
            }
            if (player.isPet || player.isNewPet) {
                this.pets.add(player);
            }

        }
    }

    private void udPlayer() {
        for (int i = this.notBosses.size() - 1; i >= 0; i--) {
            Player pl = this.notBosses.get(i);
            if (!pl.isPet && !pl.isBot && !pl.isNewPet) {
                this.notBosses.get(i).update();
            }
        }
    }

    public void removePlayer(Player player) {
        this.nonInteractiveNPCs.remove(player);
        this.humanoids.remove(player);
        this.notBosses.remove(player);
        this.players.remove(player);
        this.bosses.remove(player);
        this.pets.remove(player);
    }

        public ItemMap getItemMapByItemMapId(int itemId) {
            synchronized (this.items) {
                for (int i = 0; i < this.items.size(); i++) {
                    ItemMap item = this.items.get(i);
                    if (item != null && item.itemMapId == itemId) {
                        return item;
                    }
                }
            }
            return null;
        }
    
        public ItemMap getItemMapByTempId(int tempId) {
            synchronized (this.items) {
                for (int i = 0; i < this.items.size(); i++) {
                    ItemMap item = this.items.get(i);
                    if (item != null && item.itemTemplate != null && item.itemTemplate.id == tempId) {
                        return item;
                    }
                }
            }
            return null;
        }

    public List<ItemMap> getItemMapsForPlayer(Player player) {
        List<ItemMap> list = new ArrayList<>();
        for (ItemMap item : items) {
            if (item.itemTemplate.id == 78) {
                if (TaskService.gI().getIdTask(player) != ConstTask.TASK_3_1) {
                    continue;
                }
            }
            if (item.itemTemplate.id == 74) {
                if (TaskService.gI().getIdTask(player) < ConstTask.TASK_3_0) {
                    continue;
                }
            }
            if (item.itemTemplate.id == 726 && item.playerId != player.id) {
                continue;
            }
            list.add(item);
        }
        return list;
    }

    public Player getPlayerInMap(long idPlayer) {
        for (Player pl : humanoids) {
            if (pl != null && pl.id == idPlayer) {
                return pl;
            }
        }
        return null;
    }

    public Player getPlayerInMapOffline(Player player, long idPlayer) {
        for (Player pl : bosses) {
            if (pl.id == idPlayer && pl instanceof TrainingBoss && ((TrainingBoss) pl).playerAtt.equals(player)) {
                return pl;
            }
        }
        return null;
    }

    public synchronized void addItem(ItemMap itemMap) {
        if (itemMap != null && !items.contains(itemMap)) {
            items.add(0, itemMap);
        }
    }

    public synchronized void removeItemMap(ItemMap itemMap) {
        this.items.remove(itemMap);
    }

    public Player getRandomPlayerInMap() {
        List<Player> plNotVoHinh = new ArrayList();

        //Lỗi
        for (Player pl : this.notBosses) {
            if (pl != null && (pl.effectSkin == null || !pl.effectSkin.isVoHinh) && pl.maBuHold == null && !pl.isMabuHold) {
                plNotVoHinh.add(pl);
            }
        }

        if (!plNotVoHinh.isEmpty()) {
            return plNotVoHinh.get(Util.nextInt(0, plNotVoHinh.size() - 1));
        }

        return null;
    }

    public void load_Me_To_Another(Player player) {
        try {
            if (player.zone != null) {
                if (this.map.mapId == 164) {
                    return;
                }

                if (MapService.gI().isMapOffline(this.map.mapId)) {
                    // Load boss
                    if (player instanceof TrainingBoss || player instanceof NonInteractiveNPC) {
                        for (int i = players.size() - 1; i >= 0; i--) {
                            Player pl = players.get(i);
                            if (!player.equals(pl) && (player instanceof NonInteractiveNPC || ((TrainingBoss) player).playerAtt.equals(pl))) {
                                infoPlayer(pl, player);
                            }
                        }
                    }
                } else {
                    for (int i = players.size() - 1; i >= 0; i--) {
                        Player pl = players.get(i);
                        if (!player.equals(pl)) {
                            infoPlayer(pl, player);
                        }
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(Zone.class, e);
        }
    }

    public void load_Another_To_Me(Player player) {
        try {
            if (this.map.mapId == 164) {
                return;
            }

            if (MapService.gI().isMapOffline(this.map.mapId)) {
                // Load boss
                for (int i = this.humanoids.size() - 1; i >= 0; i--) {
                    Player pl = this.humanoids.get(i);
                    if (pl != null && (pl instanceof NonInteractiveNPC
                            || pl instanceof TrainingBoss && ((TrainingBoss) pl).playerAtt.equals(player))) {
                        infoPlayer(player, pl);
                    }
                }
            } else {
                for (int i = this.humanoids.size() - 1; i >= 0; i--) {
                    Player pl = this.humanoids.get(i);
                    if (pl != null && !player.equals(pl)) {
                        infoPlayer(player, pl);
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(Zone.class, e);
        }
    }

    public void loadBoss(Boss boss) {
        try {
            if (MapService.gI().isMapOffline(this.map.mapId)) {
                //Load boss
                for (int i = this.bosses.size() - 1; i >= 0; i--) {
                    Player pl = this.bosses.get(i);
                    if (pl != null && !boss.equals(pl) && !pl.isPl() && !pl.isPet && !pl.isNewPet) {
                        infoPlayer(boss, pl);
                        infoPlayer(pl, boss);
                    }
                }
            } else {
                for (int i = this.bosses.size() - 1; i >= 0; i--) {
                    Player pl = this.bosses.get(i);
                    if (pl != null && !boss.equals(pl)) {
                        infoPlayer(boss, pl);
                        infoPlayer(pl, boss);
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(Zone.class, e);
        }
    }

    private void infoPlayer(Player plReceive, Player plInfo) {
        ZonePresenter.sendPlayerInfo(plReceive, plInfo);
    }

    public void mapInfo(Player pl) {
        ZonePresenter.sendMapInfo(this, pl);
    }

    public TrapMap isInTrap(Player player) {
        for (TrapMap trap : this.trapMaps) {
            if (player.location.x >= trap.x && player.location.x <= trap.x + trap.w
                    && player.location.y >= trap.y && player.location.y <= trap.y + trap.h) {
                return trap;
            }
        }
        return null;
    }

    public void sendBigBoss(Player player) {
        for (Mob mob : this.mobs) {
            if (!mob.isDie() && mob.tempId == ConstMob.HIRUDEGARN) {
                if (mob.lvMob >= 1) {
                    Service.gI().sendBigBoss2(player, 6, mob);
                }
                if (mob.lvMob >= 2) {
                    Service.gI().sendBigBoss2(player, 5, mob);
                }
                break;
            }
        }
    }

    public MaBuHold getMaBuHold() {
        try {
            Map map128 = MapService.gI().getMapById(128);
            if (map128 != null && !map128.zones.isEmpty()) {
                int zId = this.zoneId < map128.zones.size() ? this.zoneId : 0;
                Zone z128 = map128.zones.get(zId);
                if (z128 != null) {
                    if (z128.maBuHolds == null || z128.maBuHolds.isEmpty()) {
                        for (int slot = 0; slot < 4; slot++) {
                            z128.maBuHolds.add(new MaBuHold(slot, null));
                        }
                    }
                    for (MaBuHold hold : z128.maBuHolds) {
                        if (hold.player == null) {
                            return hold;
                        }
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(Zone.class, e);
        }
        return null;
    }

    public void setMaBuHold(int slot, int zoneId, Player player) {
        try {
            Map map128 = MapService.gI().getMapById(128);
            if (map128 != null && !map128.zones.isEmpty()) {
                int zId = zoneId < map128.zones.size() ? zoneId : 0;
                Zone z128 = map128.zones.get(zId);
                if (z128 != null) {
                    if (z128.maBuHolds == null || z128.maBuHolds.isEmpty()) {
                        for (int s = 0; s < 4; s++) {
                            z128.maBuHolds.add(new MaBuHold(s, null));
                        }
                    }
                    if (slot < z128.maBuHolds.size()) {
                        z128.maBuHolds.set(slot, new MaBuHold(slot, player));
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(Zone.class, e);
        }
    }

    public boolean isKhongCoTrongTaiTrongKhu() {
        boolean kovao = true;
        for (int i = this.players.size() - 1; i >= 0; i--) {
            Player pl = this.players.get(i);
            if (pl == null) {
                continue;
            }
            if (!pl.isPl()) {
                kovao = false;
                break;
            }
            if (pl.zone != null && pl.zone.map != null) {
                int mId = pl.zone.map.mapId;
                if ((mId >= 21 && mId <= 23)
                        || mId == 170
                        || mId == 153
                        || mId == 52
                        || mId == 113
                        || mId == 129
                        || MapService.gI().isMapDoanhTrai(mId)
                        || MapService.gI().isMapBlackBallWar(mId)
                        || MapService.gI().isMapBanDoKhoBau(mId)
                        || MapService.gI().isMapPhoBan(mId)
                        || MapService.gI().isMapMaBu(mId)
                        || MapService.gI().isMapKhiGasHuyDiet(mId)
                        || MapService.gI().isMapConDuongRanDoc(mId)
                        || MapService.gI().isMapOffline(mId)) {
                    kovao = false;
                }
            }
        }
        return kovao;
    }

    public Player findNearestPlayer(Pet pet) {
        Player closest = null;
        int minDistance = Integer.MAX_VALUE;

        for (int i = this.players.size() - 1; i >= 0; i--) {
            Player p = this.players.get(i);
            if (p != null && !p.isDie() && !p.equals(pet.master)) {
                int distance = Math.abs(p.location.x - pet.location.x);
                if (distance < minDistance) {
                    minDistance = distance;
                    closest = p;
                }
            }
        }

        return closest;
    }

    public Mob findNearestMob(Pet pet) {
        Mob closest = null;
        int minDistance = Integer.MAX_VALUE;

        for (int i = this.mobs.size() - 1; i >= 0; i--) {
            Mob m = this.mobs.get(i);
            if (m != null && !m.isDie()) {
                int distance = Math.abs(m.location.x - pet.location.x);
                if (distance < minDistance) {
                    minDistance = distance;
                    closest = m;
                }
            }
        }

        return closest;
    }

}
