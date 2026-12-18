package nro.models.task;

import java.text.NumberFormat;
import java.util.List;
import java.util.Locale;

/**
 * Phần thưởng nhiệm vụ chính (bảng task_reward_new).
 * Hỗ trợ: POWER, POTENTIAL, GOLD, GEM, RUBY.
 */
public class TaskReward {

    public String rewardType;
    public long amount;

    public TaskReward() {
    }

    public TaskReward(String rewardType, long amount) {
        this.rewardType = rewardType;
        this.amount = amount;
    }

    public TaskReward(TaskReward other) {
        this.rewardType = other.rewardType;
        this.amount = other.amount;
    }

    public String getLabel() {
        if (rewardType == null) {
            return "";
        }
        return switch (rewardType) {
            case "POWER" -> "sức mạng";
            case "POTENTIAL" -> "tiềm năng";
            case "GOLD" -> "vàng";
            case "GEM" -> "ngọc xanh";
            case "RUBY" -> "hồng ngọc";
            default -> rewardType;
        };
    }

    public static String formatSummary(List<TaskReward> rewards) {
        if (rewards == null || rewards.isEmpty()) {
            return "";
        }
        NumberFormat nf = NumberFormat.getInstance(Locale.US);
        StringBuilder sb = new StringBuilder();
        for (TaskReward r : rewards) {
            if (r == null || r.amount <= 0 || r.rewardType == null) {
                continue;
            }
            if (sb.length() > 0) {
                sb.append(", ");
            }
            sb.append(nf.format(r.amount)).append(" ").append(r.getLabel());
        }
        return sb.toString();
    }
}