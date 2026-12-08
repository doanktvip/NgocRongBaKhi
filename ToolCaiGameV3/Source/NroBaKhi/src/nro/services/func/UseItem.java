package nro.services.func;

import java.util.HashMap;
import java.util.Map;
import nro.consts.ConstItem;
import nro.consts.ConstNpc;
import nro.models.item.Item;
import nro.services.map.NpcService;
import nro.network.Message;
import nro.network.MySession;
import nro.models.npc.MabuEgg;
import nro.models.player.Player;
import nro.services.InventoryService;
import nro.services.ItemService;
import nro.services.Service;
import nro.services.TaskService;
import nro.services.dungeon.NgocRongNamecService;
import nro.services.func.useitem.ConsumableHandler;
import nro.services.func.useitem.GiftBoxHandler;
import nro.services.func.useitem.MiniPetHandler;
import nro.services.func.useitem.SkillAndPetHandler;
import nro.services.func.useitem.TeleportAndRadarHandler;
import nro.shared.concurrency.PlayerLockManager;
import nro.utils.Logger;
import nro.utils.Util;

/**
 * Bộ điều phối trung tâm (Facade/Router) cho toàn bộ thao tác sử dụng vật phẩm.
 * Đã được tái cấu trúc từ 2.885 dòng xuống ~380 dòng bằng cách tách 5 lớp Handler
 * chuyên biệt trong gói nro.services.func.useitem.
 */
public class UseItem {

    private static final int ITEM_BOX_TO_BODY_OR_BAG = 0;
    private static final int ITEM_BAG_TO_BOX = 1;
    private static final int ITEM_BODY_TO_BOX = 3;
    private static final int ITEM_BAG_TO_BODY = 4;
    private static final int ITEM_BODY_TO_BAG = 5;
    private static final int ITEM_BAG_TO_PET_BODY = 6;
    private static final int ITEM_BODY_PET_TO_BAG = 7;
    private static final int ITEM_BAG_TO_RUONG = 8;

    private static final byte DO_USE_ITEM = 0;
    private static final byte DO_THROW_ITEM = 1;
    private static final byte ACCEPT_THROW_ITEM = 2;
    private static final byte ACCEPT_USE_ITEM = 3;

    private UseItem() {
    }

    private static final class Holder {
        private static final UseItem INSTANCE = new UseItem();
    }

    public static UseItem gI() {
        return Holder.INSTANCE;
    }

    public void getItem(MySession session, Message msg) {
        Player player = session.player;
        if (player == null) {
            return;
        }
        TransactionService.gI().cancelTrade(player);
        try {
            int type = msg.reader().readByte();
            int index = msg.reader().readByte();
            if (index == -1) {
                return;
            }
            PlayerLockManager.gI().withPlayerLock(player.id, () -> {
                switch (type) {
                    case ITEM_BOX_TO_BODY_OR_BAG:
                        InventoryService.gI().itemBoxToBodyOrBag(player, index);
                        TaskService.gI().checkDoneTaskGetItemBox(player);
                        break;
                    case ITEM_BAG_TO_BOX:
                        InventoryService.gI().itemBagToBox(player, index);
                        break;
                    case ITEM_BODY_TO_BOX:
                        InventoryService.gI().itemBodyToBox(player, index);
                        break;
                    case ITEM_BAG_TO_BODY:
                        InventoryService.gI().itemBagToBody(player, index);
                        break;
                    case ITEM_BODY_TO_BAG:
                        InventoryService.gI().itemBodyToBag(player, index);
                        break;
                    case ITEM_BAG_TO_PET_BODY:
                        InventoryService.gI().itemBagToPetBody(player, index);
                        break;
                    case ITEM_BODY_PET_TO_BAG:
                        InventoryService.gI().itemPetBodyToBag(player, index);
                        break;
                }
                if (player.setClothes != null) {
                    player.setClothes.setup();
                }
                if (player.pet != null) {
                    player.pet.setClothes.setup();
                }
                player.setClanMember();
                Service.gI().sendFlagBag(player);
                Service.gI().point(player);
                Service.gI().sendSpeedPlayer(player, -1);
            });
        } catch (Exception e) {
            Logger.logException(UseItem.class, e);
        }
    }

    public Item finditem(Player player, int iditem) {
        for (Item item : player.inventory.itemsBag) {
            if (item.isNotNullItem() && item.template.id == iditem) {
                return item;
            }
        }
        return null;
    }

    public void doItem(Player player, Message _msg) {
        TransactionService.gI().cancelTrade(player);
        Message msg = null;
        byte type;
        try {
            type = _msg.reader().readByte();
            int where = _msg.reader().readByte();
            int index = _msg.reader().readByte();
            switch (type) {
                case DO_USE_ITEM -> {
                    if (player != null && player.inventory != null) {
                        if (index != -1) {
                            if (index < 0 || index >= player.inventory.itemsBag.size()) {
                                return;
                            }
                            Item item = player.inventory.itemsBag.get(index);
                            if (item.isNotNullItem()) {
                                if (item.template.type == 23) {
                                    msg = new Message(-43);
                                    msg.writer().writeByte(type);
                                    msg.writer().writeByte(where);
                                    msg.writer().writeByte(index);
                                    msg.writer().writeUTF("Bạn chắc chắn học " + item.template.name + "?");
                                    player.sendMessage(msg);
                                } else if (item.template.id == ConstItem.RUONG_GO) {
                                    long lastReward = player.woodChest != null ? player.woodChest.lastTimeReward : 0L;
                                    if (!Util.isAfterMidnight(lastReward)) {
                                        Service.gI().sendThongBao(player, "Hãy chờ đến ngày mai");
                                        return;
                                    }
                                    msg = new Message(-43);
                                    msg.writer().writeByte(type);
                                    msg.writer().writeByte(where);
                                    msg.writer().writeByte(index);
                                    msg.writer().writeUTF("Bạn chắc muốn mở\n" + item.template.name + " ?");
                                    player.sendMessage(msg);
                                } else if (item.template.type == 22) {
                                    if (!canPlaceSatellite(player)) {
                                        Service.gI().sendThongBaoOK(player, "Mỗi map chỉ đặt được 3 Vệ Tinh");
                                        return;
                                    }
                                    msg = new Message(-43);
                                    msg.writer().writeByte(type);
                                    msg.writer().writeByte(where);
                                    msg.writer().writeByte(index);
                                    msg.writer().writeUTF("Bạn chắc muốn dùng\n" + item.template.name + " ?");
                                    player.sendMessage(msg);
                                } else {
                                    this.useItem(player, item, index);
                                }
                            }
                        } else {
                            int iditem = _msg.reader().readShort();
                            Item item = finditem(player, iditem);
                            this.useItem(player, item, index);
                        }
                    }
                }
                case DO_THROW_ITEM -> {
                    if (!(player.zone.map.mapId == 21 || player.zone.map.mapId == 22 || player.zone.map.mapId == 23)) {
                        if (index < 0) {
                            return;
                        }
                        Item item = (where == 0)
                                ? player.inventory.body.get(index)
                                : player.inventory.itemsBag.get(index);
                        if (item.isNotNullItem() && item.template.id == ConstItem.RUONG_GO) {
                            Service.gI().sendThongBao(player, "Không thể bỏ vật phẩm này.");
                            return;
                        }
                        if (!item.isNotNullItem()) {
                            return;
                        }
                        msg = new Message(-43);
                        msg.writer().writeByte(type);
                        msg.writer().writeByte(where);
                        msg.writer().writeByte(index);
                        msg.writer().writeUTF("Bạn chắc chắn muốn vứt " + item.template.name + "?");
                        player.sendMessage(msg);
                    } else {
                        Service.gI().sendThongBao(player, "Không thể thực hiện");
                    }
                }
                case ACCEPT_THROW_ITEM -> {
                    InventoryService.gI().throwItem(player, where, index);
                    Service.gI().point(player);
                    InventoryService.gI().sendItemBags(player);
                }
                case ACCEPT_USE_ITEM -> {
                    if (index >= 0 && index < player.inventory.itemsBag.size()) {
                        this.useItem(player, player.inventory.itemsBag.get(index), index);
                    }
                }
            }
        } catch (Exception e) {
            Logger.logException(UseItem.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    private void useItem(Player pl, Item item, int indexBag) {
        if (pl == null || item == null || !item.isNotNullItem()) {
            return;
        }
        if (item.template.id == ConstItem.RUONG_GO) {
            long lastReward = pl.woodChest != null ? pl.woodChest.lastTimeReward : 0L;
            if (!Util.isAfterMidnight(lastReward)) {
                Service.gI().sendThongBao(pl, "Hãy chờ đến ngày mai");
            } else {
                GiftBoxHandler.gI().openRuongGo(pl);
            }
            return;
        }
        if (item.template.strRequire > pl.nPoint.power) {
            Service.gI().sendThongBaoOK(pl, "Sức mạnh không đủ yêu cầu");
            return;
        }

        switch (item.template.type) {
            case 33 -> SkillAndPetHandler.gI().UseCard(pl, item);
            case 23 -> SkillAndPetHandler.gI().learnSkill(pl, item);
            case 22 -> TeleportAndRadarHandler.gI().controllerCallRongThan(pl, item);
            case 0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15 -> {
                InventoryService.gI().itemBagToBody(pl, indexBag);
                if (item.template.type == 8 || item.template.type == 11) {
                    Service.gI().sendFlagBag(pl);
                }
            }
            default -> {
                if (item.template.id == 13 || (item.template.id >= 60 && item.template.id <= 65)
                        || item.template.id == 352 || item.template.id == 523 || item.template.id == 595) {
                    ConsumableHandler.gI().eatPea(pl);
                    break;
                }
                if (MiniPetHandler.tryEquipMiniPet(pl, item.template.id, indexBag)) {
                    break;
                }
                handleItemByTemplateId(pl, item, indexBag);
            }
        }
        TaskService.gI().checkDoneTaskUseItem(pl, item);
        InventoryService.gI().sendItemBags(pl);
    }

    @FunctionalInterface
    private interface TemplateItemHandler {
        void handle(Player pl, Item item, int indexBag);
    }

    private static final Map<Integer, TemplateItemHandler> TEMPLATE_HANDLERS = buildTemplateHandlers();

    private static void registerTemplateHandler(Map<Integer, TemplateItemHandler> map, TemplateItemHandler handler, int... templateIds) {
        for (int id : templateIds) {
            map.put(id, handler);
        }
    }

    private static boolean canPlaceSatellite(Player pl) {
        return pl != null && pl.zone != null
                && pl.zone.items.stream().filter(it -> it != null && it.itemTemplate.type == 22).count() < 3;
    }

    private static void placeSatellite(Player pl, Item item) {
        if (canPlaceSatellite(pl)) {
            Service.gI().dropSatellite(pl, item, pl.zone, pl.location.x, pl.location.y);
            InventoryService.gI().subQuantityItemsBag(pl, item, 1);
        } else {
            Service.gI().sendThongBaoOK(pl, "Mỗi map chỉ đặt được 3 Vệ Tinh");
        }
    }

    private static Map<Integer, TemplateItemHandler> buildTemplateHandlers() {
        Map<Integer, TemplateItemHandler> map = new HashMap<>();
        map.put(992, (pl, item, bag) -> {
            pl.type = 2;
            pl.maxTime = 5;
            Service.gI().Transport(pl);
        });
        map.put(361, (pl, item, bag) -> {
            pl.idGo = (short) Util.nextInt(0, 6);
            NgocRongNamecService.gI().menuCheckTeleNamekBall(pl);
            InventoryService.gI().subQuantityItemsBag(pl, item, 1);
            InventoryService.gI().sendItemBags(pl);
        });
        map.put(1655, (pl, item, bag) -> GiftBoxHandler.gI().CapsuleKichHoat(pl, item));
        map.put(1998, (pl, item, bag) -> GiftBoxHandler.gI().openLevel12EquipmentBox(pl));
        map.put(1787, (pl, item, bag) -> TeleportAndRadarHandler.gI().MapRiengTu(pl, item));
        map.put(718, (pl, item, bag) -> ConsumableHandler.gI().VeTangNgoc(pl, item));
        map.put(1575, (pl, item, bag) -> ConsumableHandler.gI().PhaoBong(pl, item));
        map.put(1576, (pl, item, bag) -> ConsumableHandler.gI().PhaoBongVip(pl, item));
        map.put(1609, (pl, item, bag) -> ConsumableHandler.gI().KemTraiCay(pl, item));
        map.put(1608, (pl, item, bag) -> ConsumableHandler.gI().QuaThieuNhi(pl, item));
        map.put(1822, (pl, item, bag) -> TeleportAndRadarHandler.gI().RadaNgocRong(pl, item.template.id));
        map.put(1823, (pl, item, bag) -> TeleportAndRadarHandler.gI().RadaNgocRongVip(pl, item.template.id));
        map.put(1569, (pl, item, bag) -> TeleportAndRadarHandler.gI().KhoBauHaiTac(pl, item.template.id));
        registerTemplateHandler(map, (pl, item, bag) -> ConsumableHandler.gI().ThucAnChoThan(pl, item),
                1798, 1799, 1800, 1801, 1802);
        map.put(1652, (pl, item, bag) -> {
            try {
                ConsumableHandler.gI().LoaTheGioi(pl, item);
            } catch (Exception e) {
                Logger.logException(UseItem.class, e);
            }
        });
        map.put(1776, (pl, item, bag) -> GiftBoxHandler.gI().OpenHopQuaThuong(pl, item.template.id));
        map.put(1777, (pl, item, bag) -> GiftBoxHandler.gI().OpenHopQuaVip(pl, item.template.id));
        map.put(1592, (pl, item, bag) -> GiftBoxHandler.gI().OpenHopQuaGokuDay(pl, item.template.id));
        registerTemplateHandler(map, (pl, item, bag) -> GiftBoxHandler.gI().OpenHopQuaGokuDayVangNgoc(pl, item.template.id),
                1591, 1594);
        map.put(1840, (pl, item, bag) -> GiftBoxHandler.gI().OpenHopQuaGokuDayVip(pl, item.template.id));
        map.put(1757, (pl, item, bag) -> GiftBoxHandler.gI().OpenHopQuaCadic(pl, item.template.id));
        map.put(1821, (pl, item, bag) -> GiftBoxHandler.gI().OpenTrungRongNhi(pl, item.template.id));
        registerTemplateHandler(map, (pl, item, bag) -> ConsumableHandler.gI().useItemTime(pl, item),
                1635, 1614, 1615, 1616, 381, 382, 383, 384, 385, 379, 638, 579,
                1045, 663, 664, 665, 666, 667, 764, 1150, 1151, 1152, 1153, 1154,
                1233, 1532, 1628);
        registerTemplateHandler(map, (pl, item, bag) -> {
            if (pl.itemTime.isEatMeal2) {
                Service.gI().sendThongBao(pl, "Chỉ được sử dụng 1 cái");
            } else {
                ConsumableHandler.gI().useItemTime(pl, item);
            }
        }, 880, 881, 882);
        map.put(1505, (pl, item, bag) -> {
            int qty = (item.isNotNullItem() && item.isGiayMau()) ? item.quantity : 0;
            NpcService.gI().createMenuConMeo(pl, ConstNpc.event3, -1,
                    "|1|Gói Hộp đựng quà\n"
                    + "|2|Giấy màu " + qty + "/99\n"
                    + "|2|Giá vàng 2.000.000",
                    "Đồng ý", "Đóng");
        });
        registerTemplateHandler(map, (pl, item, bag) -> NpcService.gI().createMenuConMeo(pl, ConstNpc.event3_1, -1,
                "Bạn muốn gói loại nào",
                "Gói Hộp quà nhẹ nhàng", "Gói Hộp quà chỉnh chu", "Từ chối"),
                1506, 1507, 1508, 1509);
        registerTemplateHandler(map, (pl, item, bag) -> ConsumableHandler.gI().eatGrapes(pl, item), 211, 212);
        map.put(460, (pl, item, bag) -> ConsumableHandler.gI().XuongCho(pl, item));
        map.put(962, (pl, item, bag) -> GiftBoxHandler.gI().C5(pl, item));
        map.put(963, (pl, item, bag) -> GiftBoxHandler.gI().C7(pl, item));
        registerTemplateHandler(map, (pl, item, bag) -> placeSatellite(pl, item), 342, 343, 344, 345);
        map.put(380, (pl, item, bag) -> GiftBoxHandler.gI().openCSKB(pl, item));
        map.put(521, (pl, item, bag) -> ConsumableHandler.gI().useTDLT(pl, item));
        map.put(454, (pl, item, bag) -> SkillAndPetHandler.gI().usePorata(pl));
        map.put(921, (pl, item, bag) -> SkillAndPetHandler.gI().usePorata2(pl));
        map.put(1819, (pl, item, bag) -> SkillAndPetHandler.gI().usePorata3(pl));
        map.put(193, (pl, item, bag) -> {
            TeleportAndRadarHandler.gI().openCapsuleUI(pl);
            InventoryService.gI().subQuantityItemsBag(pl, item, 1);
        });
        map.put(194, (pl, item, bag) -> TeleportAndRadarHandler.gI().openCapsuleUI(pl));
        map.put(401, (pl, item, bag) -> SkillAndPetHandler.gI().changePet(pl, item));
        map.put(1795, (pl, item, bag) -> SkillAndPetHandler.gI().changePetRamdom(pl, item));
        registerTemplateHandler(map, (pl, item, bag) -> SkillAndPetHandler.gI().upSkillPet(pl, item), 402, 403, 404, 759);
        map.put(726, (pl, item, bag) -> ConsumableHandler.gI().ItemManhGiay(pl, item));
        registerTemplateHandler(map, (pl, item, bag) -> ConsumableHandler.gI().ItemSieuThanThuy(pl, item), 727, 728);
        map.put(1775, (pl, item, bag) -> GiftBoxHandler.gI().OpenHopThanlinh(pl, item.template.id));
        map.put(648, (pl, item, bag) -> GiftBoxHandler.gI().NoelItemBox(pl, item));
        map.put(1171, (pl, item, bag) -> GiftBoxHandler.gI().ChuLunBox(pl, item));
        map.put(1170, (pl, item, bag) -> GiftBoxHandler.gI().BlackGokuItemBoxEventNoel(pl, item));
        map.put(1560, (pl, item, bag) -> {
            if (InventoryService.gI().findItem(pl.inventory.itemsBag, 1561) != null) {
                GiftBoxHandler.gI().RuongNgocRong(pl, item);
            } else {
                Service.gI().sendThongBao(pl, "Bạn không có chìa khoá vàng!");
            }
        });
        map.put(736, (pl, item, bag) -> ItemService.gI().OpenItem736(pl, item));
        map.put(987, (pl, item, bag) -> Service.gI().sendThongBao(pl, "Bảo vệ trang bị không bị rớt cấp"));
        map.put(568, (pl, item, bag) -> {
            if (pl.mabuEgg == null) {
                MabuEgg.createMabuEgg(pl);
                InventoryService.gI().subQuantityItemsBag(pl, item, 1);
                if (pl.zone.map.mapId == (21 + pl.gender) && pl.mabuEgg != null) {
                    pl.mabuEgg.sendMabuEgg();
                }
            } else {
                Service.gI().sendThongBao(pl, "Bạn đã có quả trứng nên không thể sử dụng");
            }
        });
        map.put(2006, (pl, item, bag) -> Input.gI().createFormChangeNameByItem(pl));
        map.put(1758, (pl, item, bag) -> SkillAndPetHandler.gI().unlockPetSkill(pl, item, 1, "chiêu 2"));
        map.put(1759, (pl, item, bag) -> SkillAndPetHandler.gI().unlockPetSkill(pl, item, 2, "chiêu 3"));
        map.put(1760, (pl, item, bag) -> SkillAndPetHandler.gI().unlockPetSkill(pl, item, 3, "chiêu 4"));
        return Map.copyOf(map);
    }

    private void handleItemByTemplateId(Player pl, Item item, int indexBag) {
        TemplateItemHandler handler = TEMPLATE_HANDLERS.get(item.template.id);
        if (handler != null) {
            handler.handle(pl, item, indexBag);
        } else if (item.template.type == 22) {
            placeSatellite(pl, item);
        }
    }

    public void unlockPetSkill(Player pl, Item item, int skillIndex, String label) {
        SkillAndPetHandler.gI().unlockPetSkill(pl, item, skillIndex, label);
    }

    // ===== CÁC PHƯƠNG THỨC ỦY QUYỀN (DELEGATE) GIỮ TƯƠNG THÍCH NGƯỢC 100% =====

    public void openRuongGo(Player player) {
        GiftBoxHandler.gI().openRuongGo(player);
    }

    public int calculateRequiredEmptySlots(int level) {
        return GiftBoxHandler.gI().calculateRequiredEmptySlots(level);
    }

    public void RadaNgocRong(Player player, int itemUseiD) {
        TeleportAndRadarHandler.gI().RadaNgocRong(player, itemUseiD);
    }

    public void RadaNgocRongVip(Player player, int itemUseiD) {
        TeleportAndRadarHandler.gI().RadaNgocRongVip(player, itemUseiD);
    }

    public void KhoBauHaiTac(Player player, int itemUseiD) {
        TeleportAndRadarHandler.gI().KhoBauHaiTac(player, itemUseiD);
    }

    public void choseMapCapsule(Player pl, int index) {
        TeleportAndRadarHandler.gI().choseMapCapsule(pl, index);
    }

    public void eatPea(Player player) {
        ConsumableHandler.gI().eatPea(player);
    }

    public void OpenHopThanlinh(Player player, int itemUseiD) {
        GiftBoxHandler.gI().OpenHopThanlinh(player, itemUseiD);
    }

    public void OpenHopQuaThuong(Player player, int itemUseiD) {
        GiftBoxHandler.gI().OpenHopQuaThuong(player, itemUseiD);
    }

    public void OpenTrungRongNhi(Player player, int itemUseiD) {
        GiftBoxHandler.gI().OpenTrungRongNhi(player, itemUseiD);
    }

    public void OpenHopQuaVip(Player player, int itemUseiD) {
        GiftBoxHandler.gI().OpenHopQuaVip(player, itemUseiD);
    }

    public void OpenHopQuaGokuDay(Player player, int itemUseiD) {
        GiftBoxHandler.gI().OpenHopQuaGokuDay(player, itemUseiD);
    }

    public void OpenHopQuaGokuDayVangNgoc(Player player, int itemUseiD) {
        GiftBoxHandler.gI().OpenHopQuaGokuDayVangNgoc(player, itemUseiD);
    }

    public void OpenHopQuaGokuDayVip(Player player, int itemUseId) {
        GiftBoxHandler.gI().OpenHopQuaGokuDayVip(player, itemUseId);
    }

    public void OpenHopQuaCadic(Player player, int itemUseiD) {
        GiftBoxHandler.gI().OpenHopQuaCadic(player, itemUseiD);
    }

    public void NoelItemBox(Player pl, Item item) {
        GiftBoxHandler.gI().NoelItemBox(pl, item);
    }

    public void HopQuaChinhChu(Player pl, Item item) {
        GiftBoxHandler.gI().HopQuaChinhChu(pl, item);
    }

    public void HopQuaNheNhang(Player pl, Item item) {
        GiftBoxHandler.gI().HopQuaNheNhang(pl, item);
    }

    public void BlackGokuItemBoxEventNoel(Player pl, Item item) {
        GiftBoxHandler.gI().BlackGokuItemBoxEventNoel(pl, item);
    }

    public void C5(Player pl, Item item) {
        GiftBoxHandler.gI().C5(pl, item);
    }

    public void C7(Player pl, Item item) {
        GiftBoxHandler.gI().C7(pl, item);
    }

    public void ChuLunBox(Player pl, Item item) {
        GiftBoxHandler.gI().ChuLunBox(pl, item);
    }

    public void NonNoelDo(Player pl, Item item) {
        GiftBoxHandler.gI().NonNoelDo(pl, item);
    }

    public void receiveLevel12EquipmentSet(Player player, int gender) {
        GiftBoxHandler.gI().receiveLevel12EquipmentSet(player, gender);
    }

    public void LoaTheGioi(Player pl, Item item) {
        ConsumableHandler.gI().LoaTheGioi(pl, item);
    }

    public void TuiVang(Player pl, Item item) {
        GiftBoxHandler.gI().TuiVang(pl, item);
    }

    public void UseCard(Player pl, Item item) {
        SkillAndPetHandler.gI().UseCard(pl, item);
    }
}
