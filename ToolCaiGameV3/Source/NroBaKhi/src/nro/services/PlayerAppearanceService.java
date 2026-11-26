package nro.services;

import nro.consts.ConstPlayer;
import nro.consts.ConstTask;
import nro.data.DataGame;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.models.radar.Card;
import nro.models.radar.RadarCard;

/**
 * Service chuyên trách quản lý và tính toán Ngoại hình nhân vật (Avatar, Cải trang, Quần áo, Cờ, Thú cưỡi, Hào quang)
 * Tách độc lập từ Player.java theo kiến trúc Clean Layered Architecture
 */
public class PlayerAppearanceService {

    private static PlayerAppearanceService instance;

    public static PlayerAppearanceService gI() {
        if (instance == null) {
            instance = new PlayerAppearanceService();
        }
        return instance;
    }

    public static final short[][] idOutfitFusion = {
        {380, 381, 382},
        {383, 384, 385},
        {391, 392, 393},
        {870, 871, 872},
        {873, 874, 875},
        {867, 868, 869},
        {1866, 1859, 1860}, // td btc3
        {1861, 1864, 1865}, // nm btc3
        {1856, 1859, 1860}
    };

    public static final short[][] idOutfitGod = {
        {-1, 472, 473}, {-1, 476, 477}, {-1, 474, 475}
    };

    public static final short[][][] idOutfitHalloween = {
        {
            {545, 548, 549}, {547, 548, 549}, {546, 548, 549}
        },
        {
            {2082, 2085, 2086}, {2084, 2085, 2086}, {2083, 2085, 2086}
        },
        {
            {760, 761, 762}, {760, 761, 762}, {760, 761, 762}
        },
        {
            {654, 655, 656}, {654, 655, 656}, {654, 655, 656}
        },
        {
            {651, 652, 653}, {651, 652, 653}, {651, 652, 653}
        }
    };

    public static final short[][] idOutfitMafuba = {
        {1218, 1219, 1220}, {1218, 1219, 1220}, {1218, 1219, 1220}
    };

    public int getHat(Player player) {
        return -1;
    }

    public byte getAura(Player player) {
        if (player == null || !player.isPl() || player.Cards.isEmpty()) {
            return -1;
        }
        for (Card card : player.Cards) {
            if (card != null && (card.Id == 956 || card.Id == 1792 || card.Id == 1793 || card.Id == 1791 || card.Id == 1204 || card.Id == 1142) && card.Level > 1) {
                RadarCard radarTemplate = RadarService.gI().RADAR_TEMPLATE.stream().filter(r -> r.Id == card.Id).findFirst().orElse(null);
                if (radarTemplate != null) {
                    return (byte) radarTemplate.AuraId;
                }
            }
        }
        return -1;
    }

    public byte getEffFront(Player player) {
        if (player == null || player.inventory == null) {
            return -1;
        }
        if (player.inventory.itemsBody.isEmpty() || player.inventory.itemsBody.size() < 10) {
            return -1;
        }
        int levelAo = 0;
        Item.ItemOption optionLevelAo = null;
        int levelQuan = 0;
        Item.ItemOption optionLevelQuan = null;
        int levelGang = 0;
        Item.ItemOption optionLevelGang = null;
        int levelGiay = 0;
        Item.ItemOption optionLevelGiay = null;
        int levelNhan = 0;
        Item.ItemOption optionLevelNhan = null;

        Item itemAo = player.inventory.itemsBody.get(0);
        Item itemQuan = player.inventory.itemsBody.get(1);
        Item itemGang = player.inventory.itemsBody.get(2);
        Item itemGiay = player.inventory.itemsBody.get(3);
        Item itemNhan = player.inventory.itemsBody.get(4);

        if (itemAo != null && itemAo.itemOptions != null) {
            for (Item.ItemOption io : itemAo.itemOptions) {
                if (io.optionTemplate.id == 72) {
                    levelAo = io.param;
                    optionLevelAo = io;
                    break;
                }
            }
        }
        if (itemQuan != null && itemQuan.itemOptions != null) {
            for (Item.ItemOption io : itemQuan.itemOptions) {
                if (io.optionTemplate.id == 72) {
                    levelQuan = io.param;
                    optionLevelQuan = io;
                    break;
                }
            }
        }
        if (itemGang != null && itemGang.itemOptions != null) {
            for (Item.ItemOption io : itemGang.itemOptions) {
                if (io.optionTemplate.id == 72) {
                    levelGang = io.param;
                    optionLevelGang = io;
                    break;
                }
            }
        }
        if (itemGiay != null && itemGiay.itemOptions != null) {
            for (Item.ItemOption io : itemGiay.itemOptions) {
                if (io.optionTemplate.id == 72) {
                    levelGiay = io.param;
                    optionLevelGiay = io;
                    break;
                }
            }
        }
        if (itemNhan != null && itemNhan.itemOptions != null) {
            for (Item.ItemOption io : itemNhan.itemOptions) {
                if (io.optionTemplate.id == 72) {
                    levelNhan = io.param;
                    optionLevelNhan = io;
                    break;
                }
            }
        }

        if (optionLevelAo != null && optionLevelQuan != null && optionLevelGang != null && optionLevelGiay != null && optionLevelNhan != null
                && levelAo >= 8 && levelQuan >= 8 && levelGang >= 8 && levelGiay >= 8 && levelNhan >= 8) {
            return 8;
        } else if (optionLevelAo != null && optionLevelQuan != null && optionLevelGang != null && optionLevelGiay != null && optionLevelNhan != null
                && levelAo >= 7 && levelQuan >= 7 && levelGang >= 7 && levelGiay >= 7 && levelNhan >= 7) {
            return 7;
        } else if (optionLevelAo != null && optionLevelQuan != null && optionLevelGang != null && optionLevelGiay != null && optionLevelNhan != null
                && levelAo >= 6 && levelQuan >= 6 && levelGang >= 6 && levelGiay >= 6 && levelNhan >= 6) {
            return 6;
        } else if (optionLevelAo != null && optionLevelQuan != null && optionLevelGang != null && optionLevelGiay != null && optionLevelNhan != null
                && levelAo >= 5 && levelQuan >= 5 && levelGang >= 5 && levelGiay >= 5 && levelNhan >= 5) {
            return 5;
        } else if (optionLevelAo != null && optionLevelQuan != null && optionLevelGang != null && optionLevelGiay != null && optionLevelNhan != null
                && levelAo >= 4 && levelQuan >= 4 && levelGang >= 4 && levelGiay >= 4 && levelNhan >= 4) {
            return 4;
        } else {
            return -1;
        }
    }

    public short getHead(Player player) {
        if (player == null) return -1;
        if (player.isPl() && player.pet != null && (player.fusion.typeFusion == ConstPlayer.HOP_THE_GOGETA || player.fusion.typeFusion == ConstPlayer.LUONG_LONG_NHAT_THE || player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            Item item = player.inventory.itemsBody.get(5);
            Item petItem = player.pet.inventory.itemsBody.get(5);
            boolean hasItem1 = item.isNotNullItem() && (item.template.id == 1693 || item.template.id == 1553);
            boolean hasItem2 = petItem.isNotNullItem() && (petItem.template.id == 1693 || petItem.template.id == 1553);
            boolean sameItem = item.isNotNullItem() && petItem.isNotNullItem() && item.template.id == petItem.template.id;
            if (hasItem1 && hasItem2 && !sameItem) {
                return 1578;
            }
        }
        if (player.effectSkill != null && player.effectSkill.isBinh) {
            return idOutfitMafuba[player.effectSkill.typeBinh][0];
        }
        if (player.effectSkill != null && player.effectSkill.isStone) {
            return 454;
        }
        if (player.effectSkill != null && player.effectSkill.isHalloween) {
            return idOutfitHalloween[player.effectSkill.idOutfitHalloween][player.gender][0];
        }
        if (player.effectSkill != null && player.effectSkill.isMonkey) {
            return (short) ConstPlayer.HEADMONKEY[player.effectSkill.levelMonkey - 1];
        } else if (player.effectSkill != null && player.effectSkill.isSocola) {
            return 412;
        } else if (player.fusion != null && player.fusion.typeFusion != ConstPlayer.NON_FUSION) {
            if (player.fusion.typeFusion == ConstPlayer.LUONG_LONG_NHAT_THE) {
                return idOutfitFusion[player.gender == ConstPlayer.NAMEC ? 2 : 0][0];
            } else if (player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA) {
                return idOutfitFusion[player.gender == ConstPlayer.NAMEC ? 2 : 1][0];
            } else if (player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2) {
                if (player.nPoint != null && player.nPoint.levelBT == 3) {
                    return idOutfitFusion[3 + player.gender][0];
                }
                return idOutfitFusion[3 + player.gender][0];
            } else if (player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3) {
                if (player.nPoint != null && player.nPoint.levelBT == 4) {
                    return idOutfitFusion[6 + player.gender][0];
                }
                return idOutfitFusion[6 + player.gender][0];
            }
        } else if (player.inventory != null && player.inventory.itemsBody.get(5).isNotNullItem()) {
            int headId = player.inventory.itemsBody.get(5).template.head;
            if (headId != -1) {
                return (short) headId;
            }
        }
        return player.head;
    }

    public short getBody(Player player) {
        if (player == null) return -1;
        if (player.isPl() && player.pet != null && (player.fusion.typeFusion == ConstPlayer.HOP_THE_GOGETA || player.fusion.typeFusion == ConstPlayer.LUONG_LONG_NHAT_THE || player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            Item item = player.inventory.itemsBody.get(5);
            Item petItem = player.pet.inventory.itemsBody.get(5);
            boolean hasItem1 = item.isNotNullItem() && (item.template.id == 1693 || item.template.id == 1553);
            boolean hasItem2 = petItem.isNotNullItem() && (petItem.template.id == 1693 || petItem.template.id == 1553);
            boolean sameItem = item.isNotNullItem() && petItem.isNotNullItem() && item.template.id == petItem.template.id;
            if (hasItem1 && hasItem2 && !sameItem) {
                return 1581;
            }
        }
        if (player.effectSkill != null && player.effectSkill.isBinh) {
            return idOutfitMafuba[player.effectSkill.typeBinh][1];
        }
        if (player.effectSkill != null && player.effectSkill.isStone) {
            return 455;
        }
        if (player.effectSkill != null && player.effectSkill.isHalloween) {
            return idOutfitHalloween[player.effectSkill.idOutfitHalloween][player.gender][1];
        }
        if (player.effectSkill != null && player.effectSkill.isMonkey) {
            return 193;
        } else if (player.effectSkill != null && player.effectSkill.isSocola) {
            return 413;
        } else if (player.isPhuHoMapMabu && player.fusion != null && player.fusion.typeFusion == ConstPlayer.NON_FUSION) {
            return idOutfitGod[player.gender][1];
        } else if (player.fusion != null && player.fusion.typeFusion != ConstPlayer.NON_FUSION) {
            if (player.fusion.typeFusion == ConstPlayer.LUONG_LONG_NHAT_THE) {
                return idOutfitFusion[player.gender == ConstPlayer.NAMEC ? 2 : 0][1];
            } else if (player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA) {
                return idOutfitFusion[player.gender == ConstPlayer.NAMEC ? 2 : 1][1];
            } else if (player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2) {
                if (player.nPoint != null && player.nPoint.levelBT == 3) {
                    return idOutfitFusion[3 + player.gender][1];
                }
                return idOutfitFusion[3 + player.gender][1];
            } else if (player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3) {
                if (player.nPoint != null && player.nPoint.levelBT == 4) {
                    return idOutfitFusion[6 + player.gender][1];
                }
                return idOutfitFusion[6 + player.gender][1];
            }
        } else if (player.inventory != null && player.inventory.itemsBody.get(5).isNotNullItem()) {
            int body = player.inventory.itemsBody.get(5).template.body;
            if (body != -1) {
                return (short) body;
            }
        }
        if (player.inventory != null && player.inventory.itemsBody.get(0).isNotNullItem()) {
            return player.inventory.itemsBody.get(0).template.part;
        }
        return (short) (player.gender == ConstPlayer.NAMEC ? 59 : 57);
    }

    public short getLeg(Player player) {
        if (player == null) return -1;
        if (player.isPl() && player.pet != null && (player.fusion.typeFusion == ConstPlayer.HOP_THE_GOGETA || player.fusion.typeFusion == ConstPlayer.LUONG_LONG_NHAT_THE || player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA || player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2 || player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3)) {
            Item item = player.inventory.itemsBody.get(5);
            Item petItem = player.pet.inventory.itemsBody.get(5);
            boolean hasItem1 = item.isNotNullItem() && (item.template.id == 1693 || item.template.id == 1553);
            boolean hasItem2 = petItem.isNotNullItem() && (petItem.template.id == 1693 || petItem.template.id == 1553);
            boolean sameItem = item.isNotNullItem() && petItem.isNotNullItem() && item.template.id == petItem.template.id;
            if (hasItem1 && hasItem2 && !sameItem) {
                return 1582;
            }
        }
        if (player.effectSkill != null && player.effectSkill.isBinh) {
            return idOutfitMafuba[player.effectSkill.typeBinh][2];
        }
        if (player.effectSkill != null && player.effectSkill.isStone) {
            return 456;
        }
        if (player.effectSkill != null && player.effectSkill.isHalloween) {
            return idOutfitHalloween[player.effectSkill.idOutfitHalloween][player.gender][2];
        }
        if (player.effectSkill != null && player.effectSkill.isMonkey) {
            return 194;
        } else if (player.effectSkill != null && player.effectSkill.isSocola) {
            return 414;
        } else if (player.isPhuHoMapMabu && player.fusion != null && player.fusion.typeFusion == ConstPlayer.NON_FUSION) {
            return idOutfitGod[player.gender][2];
        } else if (player.fusion != null && player.fusion.typeFusion != ConstPlayer.NON_FUSION) {
            if (player.fusion.typeFusion == ConstPlayer.LUONG_LONG_NHAT_THE) {
                return idOutfitFusion[player.gender == ConstPlayer.NAMEC ? 2 : 0][2];
            } else if (player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA) {
                return idOutfitFusion[player.gender == ConstPlayer.NAMEC ? 2 : 1][2];
            } else if (player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA2) {
                if (player.nPoint != null && player.nPoint.levelBT == 3) {
                    return idOutfitFusion[3 + player.gender][2];
                }
                return idOutfitFusion[3 + player.gender][2];
            } else if (player.fusion.typeFusion == ConstPlayer.HOP_THE_PORATA3) {
                if (player.nPoint != null && player.nPoint.levelBT == 4) {
                    return idOutfitFusion[6 + player.gender][2];
                }
                return idOutfitFusion[6 + player.gender][2];
            }
        } else if (player.inventory != null && player.inventory.itemsBody.get(5).isNotNullItem()) {
            int leg = player.inventory.itemsBody.get(5).template.leg;
            if (leg != -1) {
                return (short) leg;
            }
        }
        if (player.inventory != null && player.inventory.itemsBody.get(1).isNotNullItem()) {
            return player.inventory.itemsBody.get(1).template.part;
        }
        return (short) (player.gender == 1 ? 60 : 58);
    }

    public short getFlagBag(Player player) {
        if (player == null || player.inventory == null) return -1;
        if (player.idMark != null && player.idMark.isHoldBlackBall()) {
            return 31;
        } else if (player.idNRNM >= 353 && player.idNRNM <= 359) {
            return 30;
        }
        if (TaskService.gI().getIdTask(player) == ConstTask.TASK_3_2) {
            return 28;
        }
        if (player.inventory.itemsBody.size() >= 11) {
            if (player.inventory.itemsBody.get(8).isNotNullItem()) {
                return player.inventory.itemsBody.get(8).template.part;
            }
        }
        if (player.isPet && player.inventory.itemsBody.size() >= 8) {
            if (player.inventory.itemsBody.get(7).isNotNullItem()) {
                return player.inventory.itemsBody.get(7).template.part;
            }
        }
        if (player.clan != null) {
            return (short) player.clan.imgId;
        }
        return -1;
    }

    public short getMount(Player player) {
        if (player == null || player.inventory == null) return -1;
        if (player.inventory.itemsBody.isEmpty() || player.inventory.itemsBody.size() < 10) {
            return -1;
        }
        Item item = player.inventory.itemsBody.get(9);
        if (!item.isNotNullItem()) {
            return -1;
        }
        if (item.template.type == 24 || item.template.type == 23) {
            if (item.template.gender == 3 || item.template.gender == player.gender) {
                return item.template.id;
            } else {
                return -1;
            }
        } else {
            if (item.template.id < 500) {
                return item.template.id;
            } else {
                Short value = (Short) DataGame.MAP_MOUNT_NUM.get(item.template.id);
                return value != null ? value : -1;
            }
        }
    }
}
