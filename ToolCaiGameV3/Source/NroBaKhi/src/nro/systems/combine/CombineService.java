package nro.systems.combine;

import nro.protocol.presenter.CombinePresenter;

import nro.consts.ConstNpc;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import java.io.IOException;
import java.util.HashMap;
import java.util.Map;
import java.util.function.Consumer;
import nro.models.player.Player;
import nro.network.Message;
import nro.models.npc.Npc;
import nro.services.map.NpcManager;
import nro.shared.concurrency.PlayerLockManager;
import nro.systems.combine.PhanRaTrangBiKichHoat.PhanRaTrangBi;
import nro.services.InventoryService;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 *
 * @author By Mr Blue
 */

public class CombineService {

    private static final Logger log = LoggerFactory.getLogger(CombineService.class);
    
    public static final byte MAX_STAR_ITEM = 9;
    public static final byte MAX_LEVEL_ITEM = 8;
    public static final int DANG_SINH_LE = 8999;
    
    private static final byte OPEN_TAB_COMBINE = 0;
    private static final byte REOPEN_TAB_COMBINE = 1;
    private static final byte COMBINE_SUCCESS = 2;
    private static final byte COMBINE_FAIL = 3;
    private static final byte COMBINE_DRAGON_BALL = 5;
    public static final byte OPEN_ITEM = 6;
    
    public static final int LAM_PHEP_NHAP_DA = 512;
    public static final int EP_SAO_TRANG_BI = 500;
    public static final int PHA_LE_HOA_TRANG_BI = 501;
    public static final int CHUYEN_HOA_TRANG_BI_VANG = 994;
    public static final int CHUYEN_HOA_TRANG_BI_NGOC = 995;
    public static final int PHAN_RA_TRANG_BI_KH = 996;
    public static final int TAI_TAO_CAPSULE_KH = 997;
    public static final int NANG_CAP_SAO_PHA_LE = 100;
    public static final int DANH_BONG_SAO_PHA_LE = 101;
    public static final int CUONG_HOA_LO_SAO_PHA_LE = 102;
    public static final int TAO_DA_HEMATITE = 103;
    
    public static final int GIAM_DINH_SACH = 104;
    public static final int TAY_SACH = 105;
    public static final int NANG_CAP_SACH_TUYET_KY = 106;
    public static final int HOI_PHUC_SACH = 107;
    public static final int PHAN_RA_SACH = 108;
    public static final int DUI_DUC = 109;
    public static final int DA_MAI = 110;
    public static final int TAY_SAO_TRANG_BI = 111;
    public static final int GIAI_PHONG_HOA_DA = 112;
    public static final int GIAM_DINH_SACH_2 = 113;
    public static final int TAY_SACH_2 = 114;
    public static final int THEM_LUOT_TAY_SACH = 115;
    public static final int NANG_CAP_VAT_PHAM = 510;
    public static final int NANG_CAP_BONG_TAI = 511;
    public static final int NHAP_NGOC_RONG = 513;
    public static final int PHAN_RA_DO_THAN_LINH = 514;
    public static final int CHE_TAO_TRANG_BI_THIEN_SU = 515;
    public static final int NANG_CHI_SO_BONG_TAI = 517;
    public static final int NANG_CAP_BONG_TAI3 = 455;
    public static final int NANG_CHI_SO_BONG_TAI3 = 457;

    private record CombineRecipe(Consumer<Player> showInfo, Consumer<Player> execute) {}
    private static final Map<Integer, CombineRecipe> RECIPES = new HashMap<>();

    static {
        RECIPES.put(EP_SAO_TRANG_BI, new CombineRecipe(EpSaoTrangBi::showInfoCombine, EpSaoTrangBi::epSaoTrangBi));
        RECIPES.put(PHA_LE_HOA_TRANG_BI, new CombineRecipe(PhaLeHoaTrangBi::showInfoCombine, PhaLeHoaTrangBi::phaLeHoa));
        RECIPES.put(CHUYEN_HOA_TRANG_BI_VANG, new CombineRecipe(ChuyenHoaTrangBi_Vang::chuyenHoaTrangBiVang, ChuyenHoaTrangBi_Vang::thucHienChuyenHoa));
        RECIPES.put(CHUYEN_HOA_TRANG_BI_NGOC, new CombineRecipe(ChuyenHoaTrangBi_Ngoc::chuyenHoaTrangBiNgoc, ChuyenHoaTrangBi_Ngoc::thucHienChuyenHoa));
        RECIPES.put(PHAN_RA_TRANG_BI_KH, new CombineRecipe(PhanRaTrangBi::showInfoCombine, PhanRaTrangBi::ThucHienPhanRa));
        RECIPES.put(TAI_TAO_CAPSULE_KH, new CombineRecipe(TaiTaoCapsuleKichHoat::showInfoCombine, TaiTaoCapsuleKichHoat::thucHienTaiTao));
        RECIPES.put(NHAP_NGOC_RONG, new CombineRecipe(NhapNgocRong::showInfoCombine, NhapNgocRong::nhapNgocRong));
        RECIPES.put(NANG_CAP_VAT_PHAM, new CombineRecipe(NangCapVatPham::showInfoCombine, NangCapVatPham::nangCapVatPham));
        RECIPES.put(NANG_CAP_BONG_TAI, new CombineRecipe(NangCapBongTai::showInfoCombine, NangCapBongTai::nangCapBongTai));
        RECIPES.put(NANG_CHI_SO_BONG_TAI, new CombineRecipe(NangChiSoBongTai::showInfoCombine, NangChiSoBongTai::nangChiSoBongTai));
        RECIPES.put(NANG_CAP_BONG_TAI3, new CombineRecipe(NangCapBongTai3::showInfoCombine, NangCapBongTai3::nangCapBongTai));
        RECIPES.put(NANG_CHI_SO_BONG_TAI3, new CombineRecipe(NangChiSoBongTai3::showInfoCombine, NangChiSoBongTai3::nangChiSoBongTai));
        RECIPES.put(NANG_CAP_SAO_PHA_LE, new CombineRecipe(NangCapSaoPhaLe::showInfoCombine, NangCapSaoPhaLe::nangCapSaoPhaLe));
        RECIPES.put(DANH_BONG_SAO_PHA_LE, new CombineRecipe(DanhBongSaoPhaLe::showInfoCombine, DanhBongSaoPhaLe::danhBongSaoPhaLe));
        RECIPES.put(CUONG_HOA_LO_SAO_PHA_LE, new CombineRecipe(CuongHoaLoSaoPhaLe::showInfoCombine, CuongHoaLoSaoPhaLe::cuongHoaLoSaoPhaLe));
        RECIPES.put(TAO_DA_HEMATITE, new CombineRecipe(TaoDaHematite::showInfoCombine, TaoDaHematite::taoDaHematite));
        RECIPES.put(GIAM_DINH_SACH, new CombineRecipe(GiamDinhSach::showInfoCombine, GiamDinhSach::giamDinhSach));
        RECIPES.put(GIAM_DINH_SACH_2, new CombineRecipe(GiamDinhSach::showInfoCombine2, GiamDinhSach::giamDinhSach2));
        RECIPES.put(TAY_SACH, new CombineRecipe(TaySach::showInfoCombine, TaySach::taySach));
        RECIPES.put(TAY_SACH_2, new CombineRecipe(TaySach::showInfoCombine2, TaySach::taySach2));
        RECIPES.put(NANG_CAP_SACH_TUYET_KY, new CombineRecipe(NangCapSachTuyetKy::showInfoCombine, NangCapSachTuyetKy::nangCapSachTuyetKy));
        RECIPES.put(HOI_PHUC_SACH, new CombineRecipe(HoiPhucSach::showInfoCombine, HoiPhucSach::hoiPhucSach));
        RECIPES.put(THEM_LUOT_TAY_SACH, new CombineRecipe(ThemLuotTaySach::showInfoCombine, ThemLuotTaySach::themLuotTay));
        RECIPES.put(PHAN_RA_SACH, new CombineRecipe(PhanRaSach::showInfoCombine, PhanRaSach::phanRaSach));
        RECIPES.put(CHE_TAO_TRANG_BI_THIEN_SU, new CombineRecipe(CheTaoTrangBiThienSu::showInfoCombine, CheTaoTrangBiThienSu::CheTaoTS));
        RECIPES.put(DUI_DUC, new CombineRecipe(CheTaoDuiDuc::showInfoCombine, CheTaoDuiDuc::CheTaoDuiDuc));
        RECIPES.put(DA_MAI, new CombineRecipe(TaoDaMai::showInfoCombine, TaoDaMai::CheTaoDuiDuc));
        RECIPES.put(TAY_SAO_TRANG_BI, new CombineRecipe(TaySaoTrangBi::showInfoCombine, TaySaoTrangBi::taySaoTrangBi));
        RECIPES.put(GIAI_PHONG_HOA_DA, new CombineRecipe(GiaiPhongHoaDa::showInfoCombine, GiaiPhongHoaDa::giaiPhongHoaDa));
    }

    public final Npc baHatMit;
    public final Npc whis;

    private CombineService() {
        this.baHatMit = NpcManager.getNpc(ConstNpc.BA_HAT_MIT);
        this.whis = NpcManager.getNpc(ConstNpc.WHIS);
    }

    private static final class Holder {
        private static final CombineService INSTANCE = new CombineService();
    }

    public static CombineService gI() {
        return Holder.INSTANCE;
    }

    /**
     * Hiển thị thông tin đập đồ
     *
     * @param player
     * @param index
     */
    public void showInfoCombine(Player player, int[] index) {
        if (player == null || player.combineNew == null || player.inventory == null || player.inventory.itemsBag == null) {
            return;
        }
        PlayerLockManager.gI().withPlayerLock(player.id, () -> {
            player.combineNew.clearItemCombine();
            if (index != null && index.length > 0) {
                for (int idx : index) {
                    if (idx >= 0 && idx < player.inventory.itemsBag.size()) {
                        player.combineNew.itemsCombine.add(player.inventory.itemsBag.get(idx));
                    }
                }
            }
            CombineRecipe recipe = RECIPES.get(player.combineNew.typeCombine);
            if (recipe != null) {
                recipe.showInfo().accept(player);
            }
        });
    }

    /**
     * Bắt đầu đập đồ - điều hướng từng loại đập đồ
     *
     * @param player
     */
    public void startCombine(Player player) {
        if (player == null || player.combineNew == null) {
            return;
        }
        PlayerLockManager.gI().withPlayerLock(player.id, () -> {
            CombineRecipe recipe = RECIPES.get(player.combineNew.typeCombine);
            if (recipe != null) {
                recipe.execute().accept(player);
            }
            if (player.idMark != null) {
                player.idMark.setIndexMenu(ConstNpc.IGNORE_MENU);
            }
            player.combineNew.clearParamCombine();
            player.combineNew.lastTimeCombine = System.currentTimeMillis();
        });
    }

    public void startCombineVip(Player player, int n) {
        if (player == null || player.combineNew == null) {
            return;
        }
        PlayerLockManager.gI().withPlayerLock(player.id, () -> {
            if (player.combineNew.typeCombine == PHA_LE_HOA_TRANG_BI) {
                PhaLeHoaTrangBi.phaLeHoa(player, n);
            }
            if (player.idMark != null) {
                player.idMark.setIndexMenu(ConstNpc.IGNORE_MENU);
            }
            player.combineNew.clearParamCombine();
            player.combineNew.lastTimeCombine = System.currentTimeMillis();
        });
    }

    /**
     * Mở tab đập đồ
     *
     * @param player
     * @param type kiểu đập đồ
     */
    public void openTabCombine(Player player, int type) {
        player.combineNew.setTypeCombine(type);
        CombinePresenter.gI().openTabCombine(player, OPEN_TAB_COMBINE, getTextInfoTabCombine(type), getTextTopTabCombine(type));
    }

    public void sendAddItemCombine(Player player, int npcId, Item... items) {
        CombinePresenter.gI().sendAddItemCombine(player, npcId, items);
    }

    public void sendEffectOpenItem(Player player, short icon1, short icon2) {
        CombinePresenter.gI().sendEffectOpenItem(player, OPEN_ITEM, icon1, icon2);
    }
    
    public void sendEffectCombineItem(Player player, byte type, short icon1, short icon2) {
        CombinePresenter.gI().sendEffectCombineItem(player, type, icon1, icon2);
    }
    
    private int getTempIdItemC0(int gender, int type) {
        if (type == 4) {
            return 12;
        }
        switch (gender) {
            case 0:
                switch (type) {
                    case 0:
                        return 0;
                    case 1:
                        return 6;
                    case 2:
                        return 21;
                    case 3:
                        return 27;
                }
                break;
            case 1:
                switch (type) {
                    case 0:
                        return 1;
                    case 1:
                        return 7;
                    case 2:
                        return 22;
                    case 3:
                        return 28;
                }
                break;
            case 2:
                switch (type) {
                    case 0:
                        return 2;
                    case 1:
                        return 8;
                    case 2:
                        return 23;
                    case 3:
                        return 29;
                }
                break;
        }
        return -1;
    }
    //Trả về tên đồ c0

    private String getNameItemC0(int gender, int type) {
        if (type == 4) {
            return "Rada cấp 1";
        }
        switch (gender) {
            case 0:
                switch (type) {
                    case 0:
                        return "Áo vải 3 lỗ";
                    case 1:
                        return "Quần vải đen";
                    case 2:
                        return "Găng thun đen";
                    case 3:
                        return "Giầy nhựa";
                }
                break;
            case 1:
                switch (type) {
                    case 0:
                        return "Áo sợi len";
                    case 1:
                        return "Quần sợi len";
                    case 2:
                        return "Găng sợi len";
                    case 3:
                        return "Giầy sợi len";
                }
                break;
            case 2:
                switch (type) {
                    case 0:
                        return "Áo vải thô";
                    case 1:
                        return "Quần vải thô";
                    case 2:
                        return "Găng vải thô";
                    case 3:
                        return "Giầy vải thô";
                }
                break;
        }
        return "";
    }

    /**
     * Hiệu ứng đập đồ thành công
     *
     * @param player
     */
    public boolean CheckSlot(Item trangBi, int starEmpty) {
        if (starEmpty < 8) {
            return true;
        }
        for (ItemOption io : trangBi.itemOptions) {
            if (starEmpty == 8 && io.optionTemplate.id == 228) {
                return io.param >= 8;
            } else if (starEmpty == 9 && io.optionTemplate.id == 228) {
                return io.param >= 9;
            }
        }
        
        return false;
        
    }
    
    public void sendEffSuccessVip(Player player, int iconID) {
        CombinePresenter.gI().sendEffSuccessVip(player, iconID);
    }

    public void sendEffectSuccessCombine(Player player) {
        CombinePresenter.gI().sendSimpleCombineAction(player, COMBINE_SUCCESS);
    }

    public void sendEffFailVip(Player player) {
        CombinePresenter.gI().sendSimpleCombineAction(player, (byte) 8);
    }

    public void sendEffectFailCombine(Player player) {
        CombinePresenter.gI().sendSimpleCombineAction(player, COMBINE_FAIL);
    }

    public void reOpenItemCombine(Player player) {
        CombinePresenter.gI().reOpenItemCombine(player, REOPEN_TAB_COMBINE);
    }

    public void sendEffectCombineDB(Player player, short icon) {
        CombinePresenter.gI().sendEffectCombineDB(player, COMBINE_DRAGON_BALL, icon);
    }
    
    private String getTextTopTabCombine(int type) {
        switch (type) {
            case EP_SAO_TRANG_BI:
                return "Ta sẽ phù phép\ncho trang bị của ngươi\ntrở lên mạnh mẽ";
            case PHA_LE_HOA_TRANG_BI:
                return "Ta sẽ phù phép\ncho trang bị của ngươi\ntrở thành trang bị pha lê";
            case CHUYEN_HOA_TRANG_BI_NGOC:
            case CHUYEN_HOA_TRANG_BI_VANG:
                return "Lưu ý trang bị mới\nphải hơn trang bị gốc\n1 bậc";
            case PHAN_RA_TRANG_BI_KH:
                return "Ta sẽ phù phép\nphân rã thành\nkhoáng tái chế cho ngươi";
            case TAI_TAO_CAPSULE_KH:
                return "Ta sẽ phù phép\ntái tạo thành 1 viên\nCapsule kích hoạt tự chọn";
            case NHAP_NGOC_RONG:
                return "Ta sẽ phù phép\ncho 7 viên Ngọc Rồng\nthành 1 viên Ngọc Rồng cấp cao";
            case NANG_CAP_VAT_PHAM:
                return "Ta sẽ phù phép cho trang bị của ngươi trở lên mạnh mẽ";
            case PHAN_RA_DO_THAN_LINH:
                return "Ta sẽ phân rã \n  trang bị của người thành điểm!";
            case NANG_CAP_BONG_TAI:
                return "Ta sẽ phù phép\ncho bông tai Porata của ngươi\nthành cấp 2";
            case NANG_CHI_SO_BONG_TAI:
                return "Ta sẽ phù phép\ncho bông tai Porata cấp 2 của ngươi\ncó 1 chỉ số ngẫu nhiên";
            case NANG_CAP_BONG_TAI3:
                return "Ta sẽ phù phép\ncho bông tai Porata của ngươi\nthành cấp 3";
            case NANG_CHI_SO_BONG_TAI3:
                return "Ta sẽ phù phép\ncho bông tai Porata cấp 3 của ngươi\ncó 2 chỉ số ngẫu nhiên";    
            case NANG_CAP_SAO_PHA_LE:
                return "Ta sẽ phù phép\nnâng cấp Sao Pha Lê\nthành cấp 2";
            case DANH_BONG_SAO_PHA_LE:
                return "Đánh bóng\nSao pha lê cấp 2";
            case CUONG_HOA_LO_SAO_PHA_LE:
                return "Cường hóa\nÔ Sao Pha Lê";
            case TAY_SAO_TRANG_BI:
                return "Tẩy sao\ntrang bị";
            case GIAI_PHONG_HOA_DA:
                return "Giải phong\nhóa đá";
            case TAO_DA_HEMATITE:
                return "Ta sẽ phù phép\ntạo đá hematite";
            case DUI_DUC:
                return "Ta sẽ phù phép\ntạo dùi đục";
            case DA_MAI:
                return "Ta sẽ phù phép\ntạo đá mài";
            case GIAM_DINH_SACH:
                return "Ta sẽ phù phép\ngiám định Dòng 1 sách đó cho ngươi";
            case GIAM_DINH_SACH_2:
                return "Ta sẽ phù phép\ngiám định Dòng 2 sách C2 cho ngươi";
            case TAY_SACH:
                return "Ta sẽ phù phép\ntẩy Dòng 1 sách đó cho ngươi";
            case TAY_SACH_2:
                return "Ta sẽ phù phép\ntẩy Dòng 2 sách C2 cho ngươi";
            case THEM_LUOT_TAY_SACH:
                return "Ta sẽ phù phép\nthêm lượt tẩy sách cho ngươi";
            case NANG_CAP_SACH_TUYET_KY:
                return "Ta sẽ phù phép\nnâng cấp Sách Tuyệt Kỹ cho ngươi";
            case HOI_PHUC_SACH:
                return "Ta sẽ phù phép\nphục hồi sách cho ngươi";
            case PHAN_RA_SACH:
                return "Ta sẽ phù phép\nphân rã sách đó cho ngươi";
            case CHE_TAO_TRANG_BI_THIEN_SU:
                return "Chế tạo\ntrang bị thiên sứ";
            case LAM_PHEP_NHAP_DA:
                return "Ta sẽ phù phép\n"
                        + "cho 10 mảnh đá vụn\n"
                        + "trở thành 1 đá nâng cấp";
            default:
                return "";
        }
    }
    
    private String getTextInfoTabCombine(int type) {
        switch (type) {
            case EP_SAO_TRANG_BI:
                return "Chọn trang bị\n(Áo, quần, găng, giày hoặc rađa) có ô đặt sao pha lê\nChọn loại sao pha lê\n"
                        + "Sau đó chọn 'Nâng cấp'";
            case PHA_LE_HOA_TRANG_BI:
                return "Chọn trang bị\n(Áo, quần, găng, giày hoặc rađa)\nSau đó chọn 'Nâng cấp'";
            case PHAN_RA_TRANG_BI_KH:
                return "Vào hành trang\nChọn hay nhiều\nTrang bị kích hoạt cần rã\nSau đó chọn 'Phân rã'";
            case TAI_TAO_CAPSULE_KH:
                return "Vào hành trang\nChọn 3 khoáng tái chế\nChọn 1 Capsule vỡ\nSau đó chọn 'Tái tạo'";
            case CHUYEN_HOA_TRANG_BI_NGOC:
            case CHUYEN_HOA_TRANG_BI_VANG:
                return "Vào hành trang\nChọn trang bị gốc\n(Áo,quần,găng,giày hoặc rada)\ntừ cấp[+4] trở lên\nChọn tiếp trang bị mới\nchưa nâng cấp cần nhập thể\nsau đó chọn 'Nâng cấp'";
            case NHAP_NGOC_RONG:
                return "Vào hành trang\nChọn 7 viên Ngọc Rồng (2 đến 7 sao)\nhoặc 7 viên 1 sao và 1 Lọ nước phép\nSau đó chọn 'Làm phép'";
            case NANG_CAP_VAT_PHAM:
                return "vào hành trang\nChọn trang bị\n(Áo, quần, găng, giày hoặc rađa)\nChọn loại đá để nâng cấp\n"
                        + "Sau đó chọn 'Nâng cấp'";
            case PHAN_RA_DO_THAN_LINH:
                return "vào hành trang\nChọn trang bị\n(Áo, quần, găng, giày hoặc rađa)\nChọn loại đá để phân rã\n"
                        + "Sau đó chọn 'Phân Rã'";
            case CHE_TAO_TRANG_BI_THIEN_SU:
                return "vào hành trang\nChọn 1 công thức và công thức Vip\nkèm 1 đá nâng, 1 đá may mắn\n và 999 mảnh thiên sứ\n "
                        + "Ta sẽ cho ra đồ thiên sứ từ 0-15% chỉ số\n"
                        + "Sau đó chọn 'Nâng Cấp'";
            case NANG_CAP_BONG_TAI:
                return "Vào hành trang\nChọn bông tai Porata\nChọn mảnh bông tai để nâng cấp, Số lượng 9999 cái"
                        + "\nSau đó chọn 'Nâng cấp'";
            case NANG_CHI_SO_BONG_TAI:
                return "Vào hành trang\nChọn bông tai Porata\nChọn mảnh hồn porata số lượng 99"
                        + "\ncái và đá xanh lam để nâng cấp.\nSau đó chọn 'Nâng cấp chỉ số'";
            case NANG_CAP_BONG_TAI3:
                return "Vào hành trang\nChọn bông tai Porata cấp 2\nChọn mảnh bông tai để nâng cấp, Số lượng 19999 cái"
                        + "\nSau đó chọn 'Nâng cấp'";
            case NANG_CHI_SO_BONG_TAI3:
                return "Vào hành trang\nChọn bông tai Porata Cấp 3\nChọn mảnh hồn porata số lượng 199"
                        + "\ncái và đá xanh lam để nâng cấp.\nSau đó chọn 'Nâng cấp chỉ số'";    
            case NANG_CAP_SAO_PHA_LE:
                return "Vào hành trang\nChọn đá Hematite\nChọn loại sao pha lê (cấp 1)\nSau đó chọn 'Nâng cấp'";
            case DANH_BONG_SAO_PHA_LE:
                return "Vào hành trang\nChọn loại sao pha lê cấp 2 có từ 2 viên trở lên\nChọn 1 đá mài\nSau đó chọn 'Đánh bóng'";
            case CUONG_HOA_LO_SAO_PHA_LE:
                return "Vào hành trang\nChọn trang bị có Ô sao thứ 8 trở lên chưa cường hóa\nChọn đá Hematite\nChọn dùi đục\nSau đó chọn 'Cường hóa'";
            case TAY_SAO_TRANG_BI:
                return "Vào hành trang\nChọn 1 trang bị đã ép sao pha lê\n(Xóa sạch sao về 0, giữ nguyên số lỗ và cường hóa lỗ 8-9, không hoàn lại sao cũ)";
            case GIAI_PHONG_HOA_DA:
                return "Vào hành trang\nChọn 1 Đá phong hóa (362, 569, 589, 712, 714)\nChọn 1 Bình nước phép (226)\nSau đó chọn 'Giải phong hóa'";
            case TAO_DA_HEMATITE:
                return "Vào hành trang\nChọn 5 sao pha lê cấp 1 cùng màu\nChọn 'Tạo đá Hematite'";
            case DUI_DUC:
                return "Vào hành trang\nChọn 5 viên đá Hematite\nChọn 'Tạo dùi đục'";
            case DA_MAI:
                return "Vào hành trang\nChọn 5 Dùi Đục\nChọn 'Tạo đá mài'";
            case GIAM_DINH_SACH:
                return "Vào hành trang chọn\n1 Sách C1 hoặc C2 (Dòng 1 chưa giám định)\nvà 1 Bùa giám định";
            case GIAM_DINH_SACH_2:
                return "Vào hành trang chọn\n1 Sách C2 (Dòng 2 chưa giám định)\nvà 1 Bùa giám định";
            case TAY_SACH:
                return "Vào hành trang chọn\n1 Sách C1 hoặc C2 cần tẩy Dòng 1";
            case TAY_SACH_2:
                return "Vào hành trang chọn\n1 Sách C2 cần tẩy Dòng 2";
            case THEM_LUOT_TAY_SACH:
                return "Vào hành trang chọn\n1 Sách Tuyệt Kỹ (còn dưới 5 lượt tẩy)\nvà 99 Trang sách cũ (cần 100 Hồng Ngọc)";
            case NANG_CAP_SACH_TUYET_KY:
                return "Vào hành trang chọn\nSách Tuyệt Kỹ 1 cần nâng cấp và 10 Kìm bấm giấy";
            case HOI_PHUC_SACH:
                return "Vào hành trang chọn\nCác Sách Tuyệt Kỹ cần phục hồi";
            case PHAN_RA_SACH:
                return "Vào hành trang chọn\n1 sách cần phân rã";
            case LAM_PHEP_NHAP_DA:
                return "Vào hành trang\n"
                        + "Chọn 10 mảnh đá vụn\n"
                        + "Chọn 1 bình nước phép\n"
                        + "(mua tại Uron ở trạm tàu vũ trụ)\n"
                        + "Sau đó chọn 'Làm phép'";
            default:
                return "";
        }
    }
}
