package nro.models.task;

import java.util.ArrayList;
import java.util.List;

/**
 * Mẫu nhiệm vụ chính (bảng task_main_template_new).
 *
 * @author NgocRongBaKhi
 */
public class TaskMain {

    public int id;

    public String code;

    public int index;

    public String name;

    public String detail;

    public boolean isActive = true;

    public List<SubTaskMain> subTasks;

    public List<TaskReward> rewards;

    public long lastTime;

    public TaskMain() {
        this.subTasks = new ArrayList<>();
        this.rewards = new ArrayList<>();
    }

    public TaskMain(TaskMain taskMain) {
        this.id = taskMain.id;
        this.code = taskMain.code;
        this.index = taskMain.index;
        this.name = taskMain.name;
        this.detail = taskMain.detail;
        this.isActive = taskMain.isActive;
        this.subTasks = new ArrayList<>();
        for (SubTaskMain stm : taskMain.subTasks) {
            this.subTasks.add(new SubTaskMain(stm));
        }
        this.rewards = new ArrayList<>();
        if (taskMain.rewards != null) {
            for (TaskReward r : taskMain.rewards) {
                this.rewards.add(new TaskReward(r));
            }
        }
    }
}