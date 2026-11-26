package nro.models.player;

import lombok.AllArgsConstructor;
import lombok.Getter;
import lombok.NoArgsConstructor;
import lombok.Setter;
import nro.models.player.system.Template.ItemOptionTemplate;
import nro.services.ItemService;

/**
 * Entity đại diện cho một mẫu phần thưởng Ngọc Rồng Sao Đen từ bảng CSDL reward_black_ball
 */
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
public class RewardBlackBallTemplate {

    public int id;
    public byte star;
    public String name;
    public int reward;
    public int param;

    /**
     * Lấy text hiển thị option hoàn chỉnh từ CSDL (thay thế # bằng param thực tế)
     */
    public String getOptionText() {
        ItemOptionTemplate opt = ItemService.gI().getItemOptionTemplate(this.reward);
        return opt != null ? opt.name.replaceAll("#", String.valueOf(this.param)) : (this.reward + " (+" + this.param + ")");
    }

    /**
     * Áp dụng chỉ số trực tiếp vào NPoint nhân vật
     */
    public void apply(NPoint point) {
        if (point != null) {
            point.applyOption(this.reward, this.param);
        }
    }
}
