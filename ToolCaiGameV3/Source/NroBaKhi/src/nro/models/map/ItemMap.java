package nro.models.map;

import java.util.ArrayList;
import java.util.List;
import nro.models.player.system.Template.ItemTemplate;
import nro.models.item.Item.ItemOption;
import nro.utils.Util;
import nro.services.map.ItemMapService;
import nro.services.ItemService;
import nro.services.SatelliteService;
import nro.consts.ConstItem;

public class ItemMap {

    public Zone zone;
    public int itemMapId;
    public ItemTemplate itemTemplate;
    public int quantity;

    public int x;
    public int y;
    public long playerId;
    public List<ItemOption> options;

    public long createTime;
    public int clanId = -1;

    public boolean isBlackBall;
    public boolean isNamecBall;
    public boolean isPickedUp;
    public String id;

    public int protectTime = 45_000;
    public int lifeTime = 50_000;
    public boolean canDisappear = true;
    public long lastTimeMoveToPlayer;

    public ItemMap(Zone zone, int tempId, int quantity, int x, int y, long playerId) {
        this.zone = zone;
        this.itemMapId = zone.nextItemMapId();
        this.itemTemplate = ItemService.gI().getTemplate((short) tempId);
        this.quantity = quantity;
        this.x = x;
        this.y = y;
        this.playerId = playerId != -1 ? Math.abs(playerId) : playerId;
        this.createTime = System.currentTimeMillis();
        this.options = new ArrayList<>();
        this.isBlackBall = ItemMapService.gI().isBlackBall(this.itemTemplate != null ? this.itemTemplate.id : -1);
        this.isNamecBall = ItemMapService.gI().isNamecBall(this.itemTemplate != null ? this.itemTemplate.id : -1);
        this.lastTimeMoveToPlayer = System.currentTimeMillis();
        initDefaultLifecycle();
        this.zone.addItem(this);
    }

    public ItemMap(Zone zone, ItemTemplate temp, int quantity, int x, int y, long playerId) {
        this.zone = zone;
        this.itemMapId = zone.nextItemMapId();
        this.itemTemplate = temp;
        this.quantity = quantity;
        this.x = x;
        this.y = y;
        this.playerId = playerId != -1 ? Math.abs(playerId) : playerId;
        this.createTime = System.currentTimeMillis();
        this.options = new ArrayList<>();
        this.isBlackBall = ItemMapService.gI().isBlackBall(this.itemTemplate != null ? this.itemTemplate.id : -1);
        this.isNamecBall = ItemMapService.gI().isNamecBall(this.itemTemplate != null ? this.itemTemplate.id : -1);
        this.lastTimeMoveToPlayer = System.currentTimeMillis();
        initDefaultLifecycle();
        this.zone.addItem(this);
    }

    public ItemMap(ItemMap itemMap) {
        this.zone = itemMap.zone;
        this.itemMapId = itemMap.itemMapId;
        this.itemTemplate = itemMap.itemTemplate;
        this.quantity = itemMap.quantity;
        this.x = itemMap.x;
        this.y = itemMap.y;
        this.playerId = itemMap.playerId;
        this.options = itemMap.options;
        this.isBlackBall = itemMap.isBlackBall;
        this.isNamecBall = itemMap.isNamecBall;
        this.lastTimeMoveToPlayer = itemMap.lastTimeMoveToPlayer;
        this.protectTime = itemMap.protectTime;
        this.lifeTime = itemMap.lifeTime;
        this.canDisappear = itemMap.canDisappear;
        this.createTime = System.currentTimeMillis();
        this.zone.addItem(this);
    }

    private void initDefaultLifecycle() {
        if (this.itemTemplate == null) {
            return;
        }
        int id = this.itemTemplate.id;
        int type = this.itemTemplate.type;

        if (type == 22 || id == 726 || id == 992) {
            this.protectTime = Integer.MAX_VALUE;
        }

        if (this.isNamecBall) {
            this.canDisappear = false;
        } else if (isManhDoanhTrai()) {
            this.lifeTime = 300_000;
        } else if (id == 460 && this.playerId == 123456789) {
            this.lifeTime = 5_000;
        }
    }

    public void update() {
        if (isNotNullItem()) {
            if (this.isBlackBall) {
                ItemMapService.gI().updateBlackBall(this);
                return;
            }

            //========================SATELLITE========================
            if (this.itemTemplate.type == 22) {
                SatelliteService.gI().update(this);
            }

            // 1. Hết hạn bảo hộ -> Cho phép nhặt tự do (-1)
            if (this.playerId != -1 && Util.canDoWithTime(createTime, protectTime)) {
                this.playerId = -1;
            }

            // 2. Hết hạn tồn tại -> Tự động biến mất khỏi sàn
            if (this.canDisappear && Util.canDoWithTime(createTime, lifeTime)) {
                if (this.zone != null && (this.zone.map.mapId < 21 || this.zone.map.mapId > 23)
                        && this.itemTemplate.id != 78 && this.itemTemplate.id != 726) {
                    ItemMapService.gI().removeItemMapAndSendClient(this);
                    return;
                }
            }

            //========================DHVT ITEM 726========================
            if (this.zone != null && this.zone.map.mapId == 52 && this.itemTemplate.id == 726) {
                if (this.zone.getPlayerInMap(this.playerId) == null) {
                    ItemMapService.gI().removeItemMapAndSendClient(this);
                }
            }
        }
    }

    public boolean isNotNullItem() {
        return itemTemplate != null;
    }

    public boolean isManhDoanhTrai() {
        if (this.itemTemplate == null) {
            return false;
        }
        int id = this.itemTemplate.id;
        return (id >= ConstItem.MANH_LINH_DOC_NHAN && id <= ConstItem.MANH_TRUNG_UY_XANH_LO)
                || id == ConstItem.MANH_DOC_NHAN
                || id == ConstItem.MANH_DOI_TRUONG_VANG;
    }

    public void dispose() {
        this.zone = null;
        this.itemTemplate = null;
        this.options = null;
    }
}
