package nro.protocol.presenter;

import java.util.List;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.models.shop.ItemShop;
import nro.models.shop.Shop;
import nro.models.shop.TabShop;
import nro.models.skill.SkillUtil;
import nro.network.Message;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói các gói tin Cửa hàng / Bán đồ (cmd -44, 7).
 */
public final class ShopPresenter {

    private static final Logger log = LoggerFactory.getLogger(ShopPresenter.class);

    private ShopPresenter() {
    }

    private static final class Holder {
        private static final ShopPresenter INSTANCE = new ShopPresenter();
    }

    public static ShopPresenter gI() {
        return Holder.INSTANCE;
    }

    public void sendSellConfirm(Player pl, byte where, short index, String text) {
        if (pl == null) return;
        Message msg = null;
        try {
            msg = new Message(7);
            msg.writer().writeByte(where);
            msg.writer().writeShort(index);
            msg.writer().writeUTF(text);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui xac nhan ban item (7) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void openShopType0(Player player, Shop shop, byte normalShopCmd, byte costGold, byte costGem, byte costRuby, byte costCoupon) {
        if (player == null || shop == null) return;
        Message msg = null;
        try {
            msg = new Message(-44);
            msg.writer().writeByte(normalShopCmd);
            msg.writer().writeByte(shop.tabShops.size());
            for (TabShop tab : shop.tabShops) {
                msg.writer().writeUTF(tab.name);
                msg.writer().writeByte(tab.itemShops.size());
                for (ItemShop itemShop : tab.itemShops) {
                    msg.writer().writeShort(itemShop.temp.id);
                    if (itemShop.typeSell == costGold) {
                        msg.writer().writeInt(itemShop.cost);
                        msg.writer().writeInt(0);
                    } else if (itemShop.typeSell == costGem || itemShop.typeSell == costRuby || itemShop.typeSell == costCoupon) {
                        msg.writer().writeInt(0);
                        msg.writer().writeInt(itemShop.cost);
                    }
                    msg.writer().writeByte(itemShop.options.size());
                    for (Item.ItemOption option : itemShop.options) {
                        msg.writer().writeByte(option.optionTemplate.id);
                        msg.writer().writeShort(option.param);
                    }
                    msg.writer().writeByte(itemShop.isNew ? 1 : 0);
                    if (itemShop.temp.type == 5) {
                        msg.writer().writeByte(1);
                        msg.writer().writeShort(itemShop.temp.head);
                        msg.writer().writeShort(itemShop.temp.body);
                        msg.writer().writeShort(itemShop.temp.leg);
                        msg.writer().writeShort(-1);
                    } else {
                        msg.writer().writeByte(0);
                    }
                }
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi mo openShopType0 (-44) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void openShopDanhHieu(Player player, Shop shop, byte normalShopCmd, byte costGold, byte costGem, byte costRuby, byte costCoupon) {
        if (player == null || shop == null) return;
        Message msg = null;
        try {
            msg = new Message(-44);
            msg.writer().writeByte(normalShopCmd);
            msg.writer().writeByte(2);
            for (TabShop tab : shop.tabShops) {
                msg.writer().writeUTF(tab.name);
                msg.writer().writeByte(tab.itemShops.size());
                for (ItemShop itemShop : tab.itemShops) {
                    msg.writer().writeShort(itemShop.temp.id);
                    if (itemShop.typeSell == costGold) {
                        msg.writer().writeInt(itemShop.cost);
                        msg.writer().writeInt(0);
                    } else if (itemShop.typeSell == costGem || itemShop.typeSell == costRuby || itemShop.typeSell == costCoupon) {
                        msg.writer().writeInt(0);
                        msg.writer().writeInt(itemShop.cost);
                    }
                    msg.writer().writeByte(itemShop.options.size());
                    for (Item.ItemOption option : itemShop.options) {
                        msg.writer().writeByte(option.optionTemplate.id);
                        msg.writer().writeShort(option.param);
                    }
                    msg.writer().writeByte(itemShop.isNew ? 1 : 0);
                    if (itemShop.temp.type == 5) {
                        msg.writer().writeByte(1);
                        msg.writer().writeShort(itemShop.temp.head);
                        msg.writer().writeShort(itemShop.temp.body);
                        msg.writer().writeShort(itemShop.temp.leg);
                        msg.writer().writeShort(-1);
                    } else {
                        msg.writer().writeByte(0);
                    }
                }
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi mo openShopDanhHieu (-44) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void openShopType1(Player player, Shop shop, byte kiNangShopCmd) {
        if (player == null || shop == null) return;
        Message msg = null;
        try {
            msg = new Message(-44);
            msg.writer().writeByte(kiNangShopCmd);
            msg.writer().writeByte(shop.tabShops.size());
            for (TabShop tab : shop.tabShops) {
                msg.writer().writeUTF(tab.name);
                msg.writer().writeByte(tab.itemShops.size());
                for (ItemShop itemShop : tab.itemShops) {
                    msg.writer().writeShort(itemShop.temp.id);
                    String[] subName = itemShop.temp.name.split("");
                    byte level = Byte.parseByte(subName[subName.length - 1]);

                    var skillTemplateId = SkillUtil.getTempSkillSkillByItemID(itemShop.temp.id);
                    var costPotential = SkillUtil.findSkillTemplate(skillTemplateId).skillss.stream()
                            .filter(s -> s.point == level)
                            .findFirst()
                            .map(s -> (int) s.powRequire)
                            .orElse(0);
                    msg.writer().writeLong(costPotential);

                    msg.writer().writeByte(itemShop.options.size());
                    for (Item.ItemOption option : itemShop.options) {
                        msg.writer().writeByte(option.optionTemplate.id);
                        msg.writer().writeShort(option.param);
                    }
                    msg.writer().writeByte(itemShop.isNew ? 1 : 0);
                    msg.writer().writeByte(0);
                }
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi mo openShopType1 (-44) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void openShopType3(Player player, Shop shop, byte specShopCmd) {
        if (player == null || shop == null) return;
        Message msg = null;
        try {
            msg = new Message(-44);
            msg.writer().writeByte(specShopCmd);
            msg.writer().writeByte(shop.tabShops.size());
            for (TabShop tab : shop.tabShops) {
                msg.writer().writeUTF(tab.name);
                msg.writer().writeByte(tab.itemShops.size());
                for (ItemShop itemShop : tab.itemShops) {
                    msg.writer().writeShort(itemShop.temp.id);
                    msg.writer().writeShort(itemShop.iconSpec);
                    msg.writer().writeInt(itemShop.cost);
                    msg.writer().writeByte(itemShop.options.size());
                    for (Item.ItemOption option : itemShop.options) {
                        msg.writer().writeByte(option.optionTemplate.id);
                        msg.writer().writeShort(option.param);
                    }
                    msg.writer().writeByte(itemShop.isNew ? 1 : 0);
                    if (itemShop.temp.type == 5) {
                        msg.writer().writeByte(1);
                        msg.writer().writeShort(itemShop.temp.head);
                        msg.writer().writeShort(itemShop.temp.body);
                        msg.writer().writeShort(itemShop.temp.leg);
                        msg.writer().writeShort(-1);
                    } else {
                        msg.writer().writeByte(0);
                    }
                }
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi mo openShopType3 (-44) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void openShopType4(Player player, List<Item> items) {
        if (player == null || items == null) return;
        Message msg = null;
        try {
            msg = new Message(-44);
            msg.writer().writeByte(4);
            msg.writer().writeByte(1);
            msg.writer().writeUTF("Phần\nthưởng");
            msg.writer().writeByte(items.size());
            for (Item item : items) {
                msg.writer().writeShort(item.template.id);
                msg.writer().writeUTF("|7| LUCKY REWARD");
                msg.writer().writeByte(item.itemOptions.size() + 1);
                for (Item.ItemOption io : item.itemOptions) {
                    msg.writer().writeByte(io.optionTemplate.id);
                    msg.writer().writeShort(io.param);
                }
                msg.writer().writeByte(31);
                msg.writer().writeShort(item.quantity);
                msg.writer().writeByte(1);
                if (item.template.type == 5) {
                    msg.writer().writeByte(1);
                    msg.writer().writeShort(item.template.head);
                    msg.writer().writeShort(item.template.body);
                    msg.writer().writeShort(item.template.leg);
                    msg.writer().writeShort(-1);
                } else {
                    msg.writer().writeByte(0);
                }
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi mo openShopType4 (-44) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void openShopType8(Player player, List<Item> items) {
        if (player == null || items == null) return;
        Message msg = null;
        try {
            msg = new Message(-44);
            msg.writer().writeByte(8);
            msg.writer().writeByte(1);
            msg.writer().writeUTF("Mua lại");
            msg.writer().writeByte(items.size());
            for (Item item : items) {
                int giamualaingoc = item.template.gem / 2;
                int giamualaivang = giamualaingoc == 0 ? (int) item.template.gold / 2 > 0 ? (int) item.template.gold / 2 : item.quantity * 100 : 0;
                msg.writer().writeShort(item.template.id);
                msg.writer().writeInt(giamualaivang);
                msg.writer().writeInt(giamualaingoc);
                msg.writer().writeInt(item.quantity);
                msg.writer().writeByte(item.itemOptions.size());
                for (Item.ItemOption io : item.itemOptions) {
                    msg.writer().writeByte(io.optionTemplate.id);
                    msg.writer().writeShort(io.param);
                }
                msg.writer().writeByte(0);
                if (item.template.type == 5) {
                    msg.writer().writeByte(1);
                    msg.writer().writeShort(item.template.head);
                    msg.writer().writeShort(item.template.body);
                    msg.writer().writeShort(item.template.leg);
                    msg.writer().writeShort(-1);
                } else {
                    msg.writer().writeByte(0);
                }
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi mo openShopType8 (-44) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
