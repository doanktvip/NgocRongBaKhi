package nro.models.super_rank;

import lombok.Data;
import lombok.NoArgsConstructor;

/**
 * Domain entity / DTO đại diện cho dữ liệu xếp hạng Siêu Hạng (Super Rank).
 * Đặt trong tầng models để tầng Repositories có thể sử dụng mà không vi phạm quy tắc phân lớp 1 chiều.
 */
@Data
@NoArgsConstructor
public class SuperRankBuilder {

    private long id;
    private int rank;
    private long lastPKTime;
    private long lastTimeReward;
    private int ticket;
    private int win;
    private int lose;
    private String info;

    private int head;
    private int body;
    private int leg;
    private String name;

    public void dispose() {
        name = null;
        info = null;
    }
}
