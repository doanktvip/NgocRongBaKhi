package nro.models.npc;

import nro.models.npc.list.Whis;
import nro.models.npc.list.LinhCanh;
import nro.models.npc.list.Bulma;
import nro.models.npc.list.Cargo;
import nro.models.npc.list.ThanVuTru;
import nro.models.npc.list.Tapion;
import nro.models.npc.list.DocNhan;
import nro.models.npc.list.TruongLaoGuru;
import nro.models.npc.list.Rong5Sao;
import nro.models.npc.list.Santa;
import nro.models.npc.list.Cui;
import nro.models.npc.list.ToSuKaio;
import nro.models.npc.list.Kibit;
import nro.models.npc.list.Appule;
import nro.models.npc.list.QuaTrung;
import nro.models.npc.list.KyGui;
import nro.models.npc.list.Rong7Sao;
import nro.models.npc.list.Potage;
import nro.models.npc.list.Babiday;
import nro.models.npc.list.OngGohan;
import nro.models.npc.list.DrDrief;
import nro.models.npc.list.Karin;
import nro.models.npc.list.LyTieuNuong;
import nro.models.npc.list.Rong1Sao;
import nro.models.npc.list.MrPoPo;
import nro.models.npc.list.Bill;
import nro.models.npc.list.Rong6Sao;
import nro.models.npc.list.Bardock;
import nro.models.npc.list.Uron;
import nro.models.npc.list.VuaVegeta;
import nro.models.npc.list.GokuSSJ;
import nro.models.npc.list.RongOmega;
import nro.models.npc.list.BulmaTuongLai;
import nro.models.npc.list.GhiDanh;
import nro.models.npc.list.QuyLaoKame;
import nro.models.npc.list.Calick;
import nro.models.npc.list.Rong2Sao;
import nro.models.npc.list.BaHatMit;
import nro.models.npc.list.RuongDo;
import nro.models.npc.list.ThuongDe;
import nro.models.npc.list.OngParagus;
import nro.models.npc.list.GiuMaDauBo;
import nro.models.npc.list.Vados;
import nro.models.npc.list.TrongTai;
import nro.models.npc.list.Rong4Sao;
import nro.models.npc.list.Rong3Sao;
import nro.models.npc.list.BoMong;
import nro.models.npc.list.Dende;
import nro.models.npc.list.Jaco;
import nro.models.npc.list.QuocVuong;
import nro.models.npc.list.Osin;
import nro.models.npc.list.DauThan;
import nro.models.npc.list.OngMoori;
import nro.models.npc.list.DaiThienSu;
import nro.models.npc.list.GokuSSJ2;
import nro.services.ClanService;
import nro.services.Service;
import nro.services.ItemService;
import nro.services.dungeon.NgocRongNamecService;
import nro.services.IntrinsicService;
import nro.services.InventoryService;
import nro.services.map.NpcService;
import nro.services.PetService;
import nro.services.PlayerService;
import nro.services.FriendAndEnemyService;
import nro.consts.ConstNpc;
import nro.consts.ConstPlayer;
import nro.models.boss.Boss_Manager.BossManager;
import nro.models.clan.Clan;
import nro.models.event.VuaHung;
import nro.models.event.NoiBanh;
import java.util.HashMap;
import nro.services.map.ChangeMapService;
import nro.models.player.Player;
import nro.models.item.Item;
import nro.systems.matches.PVPService;
import nro.server.Client;
import nro.server.Maintenance;
import nro.server.Manager;
import nro.services.func.Input;
import nro.services.func.UseItem;
import nro.utils.Logger;
import nro.utils.Util;
import nro.services.dungeon.SuperDivineWaterService;
import nro.services.SubMenuService;
import nro.services.shenron.Shenron_Service;
import java.util.List;
import nro.models.event.XeNuocMia;
import nro.models.npc.list.ChiChi;
import nro.models.npc.list.DrMyuu;
import nro.models.npc.list.DuaHau;
import nro.models.npc.list.ToriBot;
import nro.services.shenron.SummonDragon;
import static nro.services.shenron.SummonDragon.SHENRON_1_STAR_WISHES_1;
import static nro.services.shenron.SummonDragon.SHENRON_1_STAR_WISHES_2;
import static nro.services.shenron.SummonDragon.SHENRON_SAY;
import nro.services.shenron.SummonDragonNamek;
import nro.services.ConsignShopService;

public class NpcFactory {

    public static final java.util.Map<Long, Object> PLAYERID_OBJECT = new HashMap<>();

    @FunctionalInterface
    private interface NpcCreator {
        Npc create(int mapId, int status, int cx, int cy, int tempId, int avatar);
    }

    private static final java.util.Map<Integer, NpcCreator> NPC_REGISTRY = new HashMap<>();

    static {
        NPC_REGISTRY.put((int) ConstNpc.GHI_DANH, GhiDanh::new);
        NPC_REGISTRY.put((int) ConstNpc.TRONG_TAI, TrongTai::new);
        NPC_REGISTRY.put((int) ConstNpc.POTAGE, Potage::new);
        NPC_REGISTRY.put((int) ConstNpc.MR_POPO, MrPoPo::new);
        NPC_REGISTRY.put((int) ConstNpc.QUY_LAO_KAME, QuyLaoKame::new);
        NPC_REGISTRY.put((int) ConstNpc.TRUONG_LAO_GURU, TruongLaoGuru::new);
        NPC_REGISTRY.put((int) ConstNpc.VUA_VEGETA, VuaVegeta::new);
        NPC_REGISTRY.put((int) ConstNpc.CUA_HANG_KY_GUI, KyGui::new);
        NPC_REGISTRY.put((int) ConstNpc.ONG_GOHAN, OngGohan::new);
        NPC_REGISTRY.put((int) ConstNpc.ONG_MOORI, OngMoori::new);
        NPC_REGISTRY.put((int) ConstNpc.ONG_PARAGUS, OngParagus::new);
        NPC_REGISTRY.put((int) ConstNpc.BUNMA, Bulma::new);
        NPC_REGISTRY.put((int) ConstNpc.DENDE, Dende::new);
        NPC_REGISTRY.put((int) ConstNpc.APPULE, Appule::new);
        NPC_REGISTRY.put((int) ConstNpc.DR_DRIEF, DrDrief::new);
        NPC_REGISTRY.put((int) ConstNpc.CARGO, Cargo::new);
        NPC_REGISTRY.put((int) ConstNpc.CUI, Cui::new);
        NPC_REGISTRY.put((int) ConstNpc.SANTA, Santa::new);
        NPC_REGISTRY.put((int) ConstNpc.URON, Uron::new);
        NPC_REGISTRY.put((int) ConstNpc.BA_HAT_MIT, BaHatMit::new);
        NPC_REGISTRY.put((int) ConstNpc.RUONG_DO, RuongDo::new);
        NPC_REGISTRY.put((int) ConstNpc.DR_MYUU, DrMyuu::new);
        NPC_REGISTRY.put((int) ConstNpc.DAU_THAN, DauThan::new);
        NPC_REGISTRY.put((int) ConstNpc.CALICK, Calick::new);
        NPC_REGISTRY.put((int) ConstNpc.JACO, Jaco::new);
        NPC_REGISTRY.put((int) ConstNpc.THUONG_DE, ThuongDe::new);
        NPC_REGISTRY.put((int) ConstNpc.VADOS, Vados::new);
        NPC_REGISTRY.put((int) ConstNpc.THAN_VU_TRU, ThanVuTru::new);
        NPC_REGISTRY.put((int) ConstNpc.KIBIT, Kibit::new);
        NPC_REGISTRY.put((int) ConstNpc.OSIN, Osin::new);
        NPC_REGISTRY.put((int) ConstNpc.TORIBOT, ToriBot::new);
        NPC_REGISTRY.put((int) ConstNpc.BABIDAY, Babiday::new);
        NPC_REGISTRY.put((int) ConstNpc.LY_TIEU_NUONG, LyTieuNuong::new);
        NPC_REGISTRY.put((int) ConstNpc.LINH_CANH, LinhCanh::new);
        NPC_REGISTRY.put((int) ConstNpc.QUA_TRUNG, QuaTrung::new);
        NPC_REGISTRY.put((int) ConstNpc.QUOC_VUONG, QuocVuong::new);
        NPC_REGISTRY.put((int) ConstNpc.BUNMA_TL, BulmaTuongLai::new);
        NPC_REGISTRY.put((int) ConstNpc.RONG_OMEGA, RongOmega::new);
        NPC_REGISTRY.put((int) ConstNpc.RONG_1S, Rong1Sao::new);
        NPC_REGISTRY.put((int) ConstNpc.RONG_2S, Rong2Sao::new);
        NPC_REGISTRY.put((int) ConstNpc.RONG_3S, Rong3Sao::new);
        NPC_REGISTRY.put((int) ConstNpc.RONG_4S, Rong4Sao::new);
        NPC_REGISTRY.put((int) ConstNpc.RONG_5S, Rong5Sao::new);
        NPC_REGISTRY.put((int) ConstNpc.RONG_6S, Rong6Sao::new);
        NPC_REGISTRY.put((int) ConstNpc.RONG_7S, Rong7Sao::new);
        NPC_REGISTRY.put((int) ConstNpc.DAI_THIEN_SU, DaiThienSu::new);
        NPC_REGISTRY.put((int) ConstNpc.WHIS, Whis::new);
        NPC_REGISTRY.put((int) ConstNpc.BILL, Bill::new);
        NPC_REGISTRY.put((int) ConstNpc.BO_MONG, BoMong::new);
        NPC_REGISTRY.put((int) ConstNpc.THAN_MEO_KARIN, Karin::new);
        NPC_REGISTRY.put((int) ConstNpc.GOKU_SSJ, GokuSSJ::new);
        NPC_REGISTRY.put((int) ConstNpc.GOKU_SSJ_2, GokuSSJ2::new);
        NPC_REGISTRY.put((int) ConstNpc.TAPION, Tapion::new);
        NPC_REGISTRY.put((int) ConstNpc.DOC_NHAN, DocNhan::new);
        NPC_REGISTRY.put((int) ConstNpc.GIUMA_DAU_BO, GiuMaDauBo::new);
        NPC_REGISTRY.put((int) ConstNpc.TO_SU_KAIO, ToSuKaio::new);
        NPC_REGISTRY.put((int) ConstNpc.CHI_CHI, ChiChi::new);
        NPC_REGISTRY.put((int) ConstNpc.HUNG_VUONG, VuaHung::new);
        NPC_REGISTRY.put((int) ConstNpc.DUA_HAU, DuaHau::new);
        NPC_REGISTRY.put((int) ConstNpc.NOI_BANH, NoiBanh::new);
        NPC_REGISTRY.put((int) ConstNpc.XE_NUOC_MIA, XeNuocMia::new);
        NPC_REGISTRY.put((int) ConstNpc.BARDOCK, Bardock::new);
    }

    public static Npc createNPC(int mapId, int status, int cx, int cy, int tempId) {
        int avatar = Manager.NPC_TEMPLATES.get(tempId).avatar;
        try {
            NpcCreator creator = NPC_REGISTRY.get(tempId);
            if (creator != null) {
                return creator.create(mapId, status, cx, cy, tempId, avatar);
            }
            return new Npc(mapId, status, cx, cy, tempId, avatar) {
                @Override
                public void openBaseMenu(Player player) {
                    if (canOpenNpc(player)) {
                        super.openBaseMenu(player);
                    }
                }

                @Override
                public void confirmMenu(Player player, int select) {
                    if (canOpenNpc(player)) {
                    }
                }
            };
        } catch (Exception e) {
            Logger.logException(NpcFactory.class, e, "Lỗi load npc");
            return null;
        }
    }

    public static void createNpcRongThieng() {
        new Npc(-1, -1, -1, -1, ConstNpc.RONG_THIENG, -1) {
            @Override
            public void confirmMenu(Player player, int select) {
                switch (player.idMark.getIndexMenu()) {
                    case ConstNpc.IGNORE_MENU:
                        break;
                    case ConstNpc.SHOW_SHENRON_NAMEK_CONFIRM:
                        SummonDragonNamek.gI().showConfirmShenron(player, player.idMark.getIndexMenu(), (byte) select);
                        break;
                    case ConstNpc.SHENRON_NAMEK_CONFIRM:
                        if (select == 0) {
                            SummonDragonNamek.gI().confirmWish();
                        } else if (select == 1) {
                            SummonDragonNamek.gI().sendBlackGokuhesNamec(player);
                        }
                        break;
                    case ConstNpc.SHOW_SHENRON_EVENT_CONFIRM:
                        if (player.shenronEvent != null) {
                            player.shenronEvent.showConfirmShenron((byte) select);
                        }
                        break;
                    case ConstNpc.SHENRON_EVENT_CONFIRM:
                        if (player.shenronEvent != null) {
                            if (select == 0) {
                                player.shenronEvent.confirmWish();
                            } else if (select == 1) {
                                player.shenronEvent.sendBlackGokuhesShenron();
                            }
                        }
                        break;
                    case ConstNpc.SHENRON_CONFIRM:
                        if (select == 0) {
                            SummonDragon.gI().confirmWish();
                        } else if (select == 1) {
                            SummonDragon.gI().reOpenShenronWishes(player);
                        }
                        break;
                    case ConstNpc.SHENRON_1_1:
                        if (player.idMark.getIndexMenu() == ConstNpc.SHENRON_1_1 && select == SHENRON_1_STAR_WISHES_1.length - 1) {
                            NpcService.gI().createMenuRongThieng(player, ConstNpc.SHENRON_1_2, SHENRON_SAY, SHENRON_1_STAR_WISHES_2);
                            break;
                        }
                    case ConstNpc.SHENRON_1_2:
                        if (player.idMark.getIndexMenu() == ConstNpc.SHENRON_1_2 && select == SHENRON_1_STAR_WISHES_2.length - 1) {
                            NpcService.gI().createMenuRongThieng(player, ConstNpc.SHENRON_1_1, SHENRON_SAY, SHENRON_1_STAR_WISHES_1);
                            break;
                        }
                    case ConstNpc.SHENRON_1_3:
                        if (player.idMark.getIndexMenu() == ConstNpc.SHENRON_1_2 && select == SHENRON_1_STAR_WISHES_2.length - 1) {
                            NpcService.gI().createMenuRongThieng(player, ConstNpc.SHENRON_1_1, SHENRON_SAY, SHENRON_1_STAR_WISHES_1);
                            break;
                        }
                    default:
                        SummonDragon.gI().showConfirmShenron(player, player.idMark.getIndexMenu(), (byte) select);
                        break;
                }
            }
        };
    }

    public static void createNpcConMeo() {
        new Npc(-1, -1, -1, -1, ConstNpc.CON_MEO, 351) {
            @Override
            public void confirmMenu(Player player, int select) {
                switch (player.idMark.getIndexMenu()) {
                    case ConstNpc.IGNORE_MENU -> {
                        // Không làm gì
                    }

                    case ConstNpc.SUMMON_SHENRON_EVENT -> {
                        if (select == 0) {
                            Shenron_Service.gI().summonShenron(player);
                        }
                    }
                    case ConstNpc.MAKE_MATCH_PVP -> {
                        if (Maintenance.isRunning) {
                        }
                        PVPService.gI().sendInvitePVP(player, (byte) select);
                    }
                    case ConstNpc.MAKE_FRIEND -> {
                        if (select == 0) {
                            Object playerId = PLAYERID_OBJECT.get(player.id);
                            if (playerId != null) {
                                try {
                                    FriendAndEnemyService.gI().acceptMakeFriend(player,
                                            Integer.parseInt(String.valueOf(playerId)));
                                } catch (NumberFormatException e) {
                                }
                            }
                        }
                    }
                    case 206783 -> {
                        switch (select) {
                            case 0 ->
                                Input.gI().createFormBotQuai(player);
                            case 1 ->
                                Input.gI().createFormBotItem(player);
                            case 2 ->
                                Input.gI().createFormBotBoss(player);
                            case 3 ->
                                Input.gI().createFormBotAttackPlayer(player);
                            default ->
                                Service.gI().sendThongBao(player, "Lựa chọn không hợp lệ.");
                        }
                    }
                    case ConstNpc.CAPSULE_KICH_HOAT -> {
                        try {
                            switch (select) {
                                case 0: // Áo
                                    ItemService.gI().OpenSKH(player, 1655, 0);
                                    break;
                                case 1: // Quần
                                    ItemService.gI().OpenSKH(player, 1655, 1);
                                    break;
                                case 2: // Găng
                                    ItemService.gI().OpenSKH(player, 1655, 2);
                                    break;
                                case 3: // Giày
                                    ItemService.gI().OpenSKH(player, 1655, 3);
                                    break;
                                case 4: // Rada
                                    ItemService.gI().OpenSKH(player, 1655, 4);
                                    break;
                                default:
                                    Service.gI().sendThongBao(player, "Lựa chọn không hợp lệ.");
                                    break;
                            }
                        } catch (Exception e) {
                            e.printStackTrace();
                        }
                    }
                    case ConstNpc.HOP_TRANG_BI_CAP_12 -> {
                        if (select >= ConstPlayer.TRAI_DAT && select <= ConstPlayer.XAYDA) {
                            UseItem.gI().receiveLevel12EquipmentSet(player, select);
                        }
                    }
                    case 900 -> {
                        if (select == 0) {
                            Input.gI().createFormFindPlayer1(player);
                        }
                    }
                    case ConstNpc.REVENGE -> {
                        if (select == 0) {
                            PVPService.gI().acceptRevenge(player);
                        }
                    }
                    case ConstNpc.TUTORIAL_SUMMON_DRAGON -> {
                        if (select == 0) {
                            NpcService.gI().createTutorial(player, -1, SummonDragon.SUMMON_SHENRON_TUTORIAL);
                        }
                    }
                    case ConstNpc.SUMMON_SHENRON -> {
                        if (select == 0) {
                            NpcService.gI().createTutorial(player, -1, SummonDragon.SUMMON_SHENRON_TUTORIAL);
                        } else if (select == 1) {
                            SummonDragon.gI().summonShenron(player);
                        }
                    }

                    case ConstNpc.MENU_OPTION_USE_ITEM726 -> {
                        if (select == 0) {
                            SuperDivineWaterService.gI().joinMapThanhThuy(player);
                        }
                    }
                    case ConstNpc.MENU_SIEU_THAN_THUY -> {
                        if (select == 0) {
                            ChangeMapService.gI().changeMap(player, 46, -1, Util.nextInt(300, 400), 408);
                        }
                    }
                    case ConstNpc.TAP_TU_DONG_CONFIRM -> {
                        if (select == 0) {
                            ChangeMapService.gI().changeMapBySpaceShip(player, player.lastMapOffline, player.lastZoneOffline, player.lastXOffline);
                        }
                    }
                    case ConstNpc.INTRINSIC -> {
                        switch (select) {
                            case 0 ->
                                IntrinsicService.gI().showAllIntrinsic(player);
                            case 1 ->
                                IntrinsicService.gI().showConfirmOpen(player);
                            case 2 ->
                                IntrinsicService.gI().showConfirmOpenVip(player);
                            default -> {
                            }
                        }
                    }
                    case ConstNpc.CONFIRM_OPEN_INTRINSIC -> {
                        if (select == 0) {
                            IntrinsicService.gI().open(player);
                        }
                    }
                    case ConstNpc.CONFIRM_OPEN_INTRINSIC_VIP -> {
                        if (select == 0) {
                            IntrinsicService.gI().openVip(player);
                        }
                    }
                    case ConstNpc.CONFIRM_LEAVE_CLAN -> {
                        if (select == 0) {
                            ClanService.gI().leaveClan(player);
                        }
                    }
                    case ConstNpc.CONFIRM_NHUONG_PC -> {
                        if (select == 0) {
                            ClanService.gI().phongPc(player, (int) PLAYERID_OBJECT.get(player.id));
                        }
                    }

                    case ConstNpc.BAN_PLAYER -> {
                        if (select == 0) {
                            PlayerService.gI().banPlayer((Player) PLAYERID_OBJECT.get(player.id));
                            Service.gI().sendThongBao(player, "Ban người chơi " + ((Player) PLAYERID_OBJECT.get(player.id)).name + " thành công");
                        }
                    }
                    case ConstNpc.BUFF_PET -> {
                        if (select == 0) {
                            Player pl = (Player) PLAYERID_OBJECT.get(player.id);
                            if (pl.pet == null) {
                                PetService.gI().createNormalPet(pl);
                                Service.gI().sendThongBao(player, "Phát đệ tử cho " + ((Player) PLAYERID_OBJECT.get(player.id)).name + " thành công");
                            }
                        }
                    }
                    case ConstNpc.SUB_MENU -> {
                        Player pl = (Player) PLAYERID_OBJECT.get(player.id);
                        switch (select) {
                            case 0 ->
                                SubMenuService.gI().controller(player, (int) pl.id, SubMenuService.OTT);
                            case 1 ->
                                SubMenuService.gI().controller(player, (int) pl.id, SubMenuService.CUU_SAT);

                        }
                    }

                    case ConstNpc.BUY_BACK -> {
//                        if (select == 0) {
//                            Player pl = (Player) PLAYERID_OBJECT.get(player.id);
//                            BuyBackService.gI().buyItem(player, pl);
//                        }
                    }
                    case ConstNpc.MENU_ADMIN -> {
                        switch (select) {
                            case 0 -> {
                                for (int i = 14; i <= 20; i++) {
                                    Item item = ItemService.gI().createNewItem((short) i);
                                    InventoryService.gI().addItemBag(player, item);
                                }
                                InventoryService.gI().sendItemBags(player);
                            }
                            case 1 -> {
                                PetService.gI().createNormalPet(player, null);
                            }
                            case 2 -> {
                                if (player.isAdmin()) {
                                    System.out.println(player.name + " Đang bảo trì game!");
                                    Maintenance.gI().startSeconds(5);
                                }
                            }
                            case 3 ->
                                Input.gI().createFormFindPlayer(player);
                            case 4 ->
                                BossManager.gI().showListBoss(player);
                        }
                    }
                    case ConstNpc.CONFIRM_DISSOLUTION_CLAN -> {
                        switch (select) {
                            case 0 -> {
                                Clan clan = player.clan;
                                clan.deleteDB(clan.id);
                                Manager.CLANS.remove(clan);
                                player.clan = null;
                                player.clanMember = null;
                                ClanService.gI().sendMyClan(player);
                                ClanService.gI().sendClanId(player);
                                Service.gI().sendThongBao(player, "Đã giải tán bang hội.");
                            }

                        }
                    }
                    case 671 -> {
                        switch (select) {
                            case 0 -> {
                                long[] time = new long[]{900000, 1800000, 3600000, 86400000, 259200000, 604800000, 1296000000};
                                var bb = ItemService.gI().getTemplate(player.LearnSkill.ItemTemplateSkillId);
                                String[] subName = bb.name.split("");
                                byte level = Byte.parseByte(subName[subName.length - 1]);
                                player.LearnSkill.Time = time[level - 1] + System.currentTimeMillis();
                                player.nPoint.tiemNang -= player.LearnSkill.Potential;
                                Service.gI().point(player);
                                Service.gI().ClosePanel(player);
                                NpcService.gI().createTutorial(player, NpcService.gI().getAvatar(13 + player.gender), "Con đã học thành công, hãy cố gắng chờ đợi nha");
                                break;
                            }
                            case 1 -> {

                                break;
                            }
                        }
                    }
                    case ConstNpc.event3 -> {
                        Item gm = InventoryService.gI().findItemBag(player, 1505);
                        int giayMauCount = (gm != null) ? gm.quantity : 0;

                        if (giayMauCount < 99) {
                            Service.gI().sendThongBaoOK(player, "Bạn chưa có đủ 99 Giấy Màu");
                            break;
                        }

                        InventoryService.gI().subQuantityItemsBag(player, gm, 99);

                        Item tv = ItemService.gI().createNewItem((short) 1506, 1);
                        InventoryService.gI().addItemBag(player, tv);
                        InventoryService.gI().sendItemBags(player);

                        break;
                    }
                    case ConstNpc.event3_1 -> {
                        Item socola = InventoryService.gI().findItemBag(player, 1507);
                        Item hoahonggiay = InventoryService.gI().findItemBag(player, 1508);
                        Item notrangtri = InventoryService.gI().findItemBag(player, 1509);
                        Item hopdungqua = InventoryService.gI().findItemBag(player, 1506);

                        if (socola == null || socola.quantity < 5) {
                            Service.gI().sendThongBaoOK(player, "Bạn chưa đủ 5 Socola.");
                            break;
                        }

                        if (hoahonggiay == null || hoahonggiay.quantity < 30) {
                            Service.gI().sendThongBaoOK(player, "Bạn chưa đủ 30 Hoa Hồng Giấy.");
                            break;
                        }

                        if (notrangtri == null || notrangtri.quantity < 1) {
                            Service.gI().sendThongBaoOK(player, "Bạn chưa đủ 1 Nơ Trang Trí.");
                            break;
                        }

                        if (hopdungqua == null || hopdungqua.quantity < 1) {
                            Service.gI().sendThongBaoOK(player, "Bạn chưa đủ 1 Hộp Đựng Quà.");
                            break;
                        }

                        switch (select) {
                            case 0 -> {
                                Item hopqua_01 = ItemService.gI().createNewItem((short) 1510, 1);
                                InventoryService.gI().subQuantityItemsBag(player, socola, 5);
                                InventoryService.gI().subQuantityItemsBag(player, hoahonggiay, 30);
                                InventoryService.gI().subQuantityItemsBag(player, hopdungqua, 1);
                                InventoryService.gI().addItemBag(player, hopqua_01);
                                InventoryService.gI().sendItemBags(player);

                                Service.gI().sendThongBaoOK(player, "Bạn nhận được quà");
                            }
                            case 1 -> {
                                Item hopqua_02 = ItemService.gI().createNewItem((short) 1511, 1);
                                InventoryService.gI().subQuantityItemsBag(player, socola, 5);
                                InventoryService.gI().subQuantityItemsBag(player, hoahonggiay, 30);
                                InventoryService.gI().subQuantityItemsBag(player, hopdungqua, 1);
                                InventoryService.gI().subQuantityItemsBag(player, notrangtri, 1);
                                InventoryService.gI().addItemBag(player, hopqua_02);
                                InventoryService.gI().sendItemBags(player);

                                Service.gI().sendThongBaoOK(player, "Bạn nhận được quà");
                            }

                        }

                        break;
                    }

                    case ConstNpc.CONFIRM_REMOVE_ALL_ITEM_LUCKY_ROUND -> {
                        if (select == 0) {
                            for (int i = 0; i < player.inventory.itemsBoxLuckyRound.size(); i++) {
                                player.inventory.itemsBoxLuckyRound.set(i, ItemService.gI().createItemNull());
                            }
                            player.inventory.itemsBoxLuckyRound.clear();
                            Service.gI().sendThongBao(player, "Đã xóa hết vật phẩm trong rương");
                        }
                    }

                    case ConstNpc.MENU_FIND_PLAYER -> {
                        Player p = (Player) PLAYERID_OBJECT.get(player.id);
                        if (p != null) {
                            switch (select) {
                                case 0 -> {
                                    if (p.zone != null) {
                                        ChangeMapService.gI().changeMapYardrat(player, p.zone, p.location.x, p.location.y);
                                    }
                                }
                                case 1 -> {
                                    if (p.zone != null) {
                                        ChangeMapService.gI().changeMap(p, player.zone, player.location.x, player.location.y);
                                    }
                                }
                                case 2 ->
                                    Input.gI().createFormChangeName(player, p);
                                case 3 -> {
                                    String[] selects = new String[]{"Đồng ý", "Hủy"};
                                    NpcService.gI().createMenuConMeo(player, ConstNpc.BAN_PLAYER, -1,
                                            "Bạn có chắc chắn muốn ban " + p.name, selects, p);
                                }
                                case 4 -> {
                                    Service.gI().sendThongBao(player, "Kik người chơi " + p.name + " thành công");
                                    Client.gI().getPlayers().remove(p);
                                    Client.gI().kickSession(p.getSession());
                                }
                            }
                        }
                    }
                    case ConstNpc.CONFIRM_TELE_NAMEC -> {
                        if (select == 0) {
                            NgocRongNamecService.gI().teleportToNrNamec(player);
                            player.inventory.subGem(10);
                            Service.gI().sendMoney(player);
                        }
                    }
                    case ConstNpc.MA_BAO_VE -> {
                        if (select == 0) {
                            int pin = player.protection != null ? player.protection.pin : 0;
                            if (pin == 0) {
                                if (player.inventory.trySubGold(500_000)) {
                                    Service.gI().sendMoney(player);
                                    int newPin = player.idMark.getMbv();
                                    if (player.protection != null) {
                                        player.protection.pin = newPin;
                                        player.protection.active = true;
                                        player.protection.unlockTime = 0L;
                                    }
                                    Service.gI().sendThongBao(player, "Kích hoạt thành công, tài khoản đang được bảo vệ");
                                } else {
                                    Service.gI().sendThongBao(player, "Bạn không đủ tiền để kích hoạt bảo vệ tài khoản");
                                }
                            } else {
                                if (player.protection != null && player.protection.active) {
                                    player.protection.active = false;
                                    Service.gI().sendThongBao(player, "Chức năng bảo vệ tài khoản đang tắt");
                                } else if (player.protection != null) {
                                    player.protection.active = true;
                                    Service.gI().sendThongBao(player, "Tài khoản đang được bảo vệ");
                                }
                            }
                        }
                    }
                    case ConstNpc.UP_TOP_ITEM -> {
                        if (select == 0) {
                            if (player.inventory.gem >= 50 && player.idMark.getIdItemUpTop() != -1) {
                                nro.models.shop.ky_gui.ConsignItem it = ConsignShopService.gI().getItemBuy(player.idMark.getIdItemUpTop());
                                if (it == null || it.isBuy) {
                                    Service.gI().sendThongBao(player, "Vật phẩm không tồn tại hoặc đã được bán");
                                    return;
                                }
                                if (it.player_sell != player.id) {
                                    Service.gI().sendThongBao(player, "Vật phẩm không thuộc quyền sở hữu");
                                    ConsignShopService.gI().openShopKyGui(player);
                                    return;
                                }
                                player.inventory.gem -= 5;
                                Service.gI().sendMoney(player);
                                Service.gI().sendThongBao(player, "Thành công");
                                it.isUpTop += 1;
                                ConsignShopService.gI().openShopKyGui(player);
                            } else {
                                Service.gI().sendThongBao(player, "Bạn không đủ ngọc");
                                player.idMark.setIdItemUpTop(-1);
                            }
                        }
                    }
                    case ConstNpc.RUONG_GO -> {
                        int i = player.indexWoodChest;
                        if (i < 0) {
                            return;
                        }
                        Item itemWoodChest = player.itemsWoodChest.get(i);
                        player.indexWoodChest--;
                        String info = "|1|" + itemWoodChest.template.name;
                        String info2 = "\n|2|";
                        if (!itemWoodChest.itemOptions.isEmpty()) {
                            for (Item.ItemOption io : itemWoodChest.itemOptions) {
                                if (io.optionTemplate.id != 102 && io.optionTemplate.id != 73) {
                                    info2 += io.getOptionString() + "\n";
                                }
                            }
                        }
                        info = (info2.length() > "\n|2|".length() ? (info + info2).trim() : info.trim()) + "\n|0|" + itemWoodChest.template.description;
                        NpcService.gI().createMenuConMeo(player, ConstNpc.RUONG_GO, -1, "Bạn nhận được\n"
                                + info.trim(), "OK" + (i > 0 ? " [" + i + "]" : ""));
                    }
                    case ConstNpc.MENU_XUONG_TANG_DUOI -> {
                        if (player.fightMabu.pointMabu >= player.fightMabu.POINT_MAX && player.zone.map.mapId != 120) {
                            ChangeMapService.gI().changeMap(player, player.zone.map.mapIdNextMabu((short) player.zone.map.mapId), -1, -1, 100);
                        }
                    }
                }
            }
        };
    }

}
