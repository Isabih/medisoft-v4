<div style="
    background-color: #f5f7fa;
    min-height: 100vh;
    padding: 20px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
">
    <div style="
        max-width: 900px;
        margin: 0 auto;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    ">
        <!-- Header -->
        <div style="
            background: #2563eb;
            padding: 24px;
            text-align: center;
            color: white;
        ">
            <h1 style="
                margin: 0;
                font-size: 24px;
                font-weight: 600;
            ">Maternal Health Record</h1>
            <p style="
                margin: 8px 0 0 0;
                opacity: 0.9;
                font-size: 14px;
            ">Pregnancy and Delivery Information Form</p>
        </div>

        <!-- Form -->
        <div style="padding: 32px;">
            <form action="##" method="post">
                
                <!-- Pregnancy Information -->
                <div style="
                    background: #f8fafc;
                    border-left: 4px solid #2563eb;
                    padding: 16px 20px;
                    margin-bottom: 24px;
                    border-radius: 4px;
                ">
                    <h3 style="
                        margin: 0 0 16px 0;
                        color: #1e293b;
                        font-size: 18px;
                        font-weight: 600;
                    ">Pregnancy Information</h3>
                </div>

                <div style="
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                    gap: 20px;
                    margin-bottom: 32px;
                ">
                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Gestité/Gestity</label>
                        <select id="gestite" name="gestite" required style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                            <option value="" disabled selected>-- Select Gestité --</option>
                            <?php for ($k = 0; $k <= 20; $k++) { echo "<option value=\"$k\">$k</option>"; } ?>
                        </select>
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Parité/Parity</label>
                        <select id="parity" name="parity" required style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                            <option value="" disabled selected>-- Select Parité --</option>
                            <?php for ($b = 0; $b <= 20; $b++) { echo "<option value=\"$b\">$b</option>"; } ?>
                        </select>
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">DDR/LMP</label>
                        <input type="date" id="DDR" name="DDR" required style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">DPA/EDD</label>
                        <input type="date" id="DPA" name="DPA" required style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Gestational age in weeks</label>
                        <input type="text" id="gest_age" name="gest_age" inputmode="numeric" pattern="^([7-9]|[1-8][0-9]|90)$" required placeholder="Enter weeks (7-90)" style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Fetal Heart Rate (bpm)</label>
                        <select id="bpm" name="bpm" required style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                            <option value="">-- Select Heart Rate --</option>
                            <?php for ($i = 60; $i <= 200; $i++) { echo "<option value=\"$i\">$i</option>"; } ?>
                        </select>
                    </div>
                </div>

                <!-- Medical History -->
                <div style="
                    background: #f8fafc;
                    border-left: 4px solid #059669;
                    padding: 16px 20px;
                    margin-bottom: 24px;
                    border-radius: 4px;
                ">
                    <h3 style="
                        margin: 0 0 16px 0;
                        color: #1e293b;
                        font-size: 18px;
                        font-weight: 600;
                    ">Medical History</h3>
                </div>

                <div style="
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                    gap: 20px;
                    margin-bottom: 32px;
                ">
                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Number of C/section</label>
                        <select id="cs_count" name="cs_count" required style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                            <option value="" disabled selected>-- Select Number --</option>
                            <?php for ($j = 0; $j <= 10; $j++) { echo "<option value=\"$j\">$j</option>"; } ?>
                        </select>
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Date of birth for last born</label>
                        <input type="date" id="last_birth_date" name="last_birth_date" required style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Term of Pregnancy</label>
                        <select id="term" name="term" required style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                            <option value="" disabled selected>-- Select Term --</option>
                            <option value="term">Term delivery (37-42 weeks)</option>
                            <option value="premature">Premature (<37 weeks)</option>
                            <option value="post">Post term (>42 weeks)</option>
                        </select>
                    </div>
                </div>

                <!-- Delivery Information -->
                <div style="
                    background: #f8fafc;
                    border-left: 4px solid #dc2626;
                    padding: 16px 20px;
                    margin-bottom: 24px;
                    border-radius: 4px;
                ">
                    <h3 style="
                        margin: 0 0 16px 0;
                        color: #1e293b;
                        font-size: 18px;
                        font-weight: 600;
                    ">Delivery Information</h3>
                </div>

                <div style="
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                    gap: 20px;
                    margin-bottom: 32px;
                ">
                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Date and time of delivery</label>
                        <input type="datetime-local" id="delivery_date" name="delivery_date" required style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 10px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Companion during labor (Y/N)</label>
                        <div style="
                            display: flex;
                            gap: 16px;
                            padding: 12px;
                            background: #f9fafb;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                        ">
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="accompany" value="Y" required style="margin-right: 6px;"> Yes
                            </label>
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="accompany" value="N" required style="margin-right: 6px;"> No
                            </label>
                        </div>
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 6px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Onset of labour</label>
                        <input type="text" name="onset_labour" required style="
                            width: 100%;
                            padding: 12px;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            font-size: 14px;
                            background: white;
                        ">
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 10px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Prolonged labour (Y/N)</label>
                        <div style="
                            display: flex;
                            gap: 16px;
                            padding: 12px;
                            background: #f9fafb;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                        ">
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="prolonged_labour" value="Y" required style="margin-right: 6px;"> Yes
                            </label>
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="prolonged_labour" value="N" required style="margin-right: 6px;"> No
                            </label>
                        </div>
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 10px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Use of Oxytocin (Y/N)</label>
                        <div style="
                            display: flex;
                            gap: 16px;
                            padding: 12px;
                            background: #f9fafb;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                        ">
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="oxytocin_use" value="Y" required style="margin-right: 6px;"> Yes
                            </label>
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="oxytocin_use" value="N" required style="margin-right: 6px;"> No
                            </label>
                        </div>
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 10px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Delivery location</label>
                        <div style="
                            display: flex;
                            gap: 16px;
                            padding: 12px;
                            background: #f9fafb;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                        ">
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="delivery_place" value="H" required style="margin-right: 6px;"> Home
                            </label>
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="delivery_place" value="F" required style="margin-right: 6px;"> Facility
                            </label>
                        </div>
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 10px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Delivery with episiotomy (Y/N)</label>
                        <div style="
                            display: flex;
                            gap: 16px;
                            padding: 12px;
                            background: #f9fafb;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                        ">
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="episiotomy" value="Y" required style="margin-right: 6px;"> Yes
                            </label>
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="episiotomy" value="N" required style="margin-right: 6px;"> No
                            </label>
                        </div>
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 10px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Provider qualification</label>
                        <div style="
                            display: flex;
                            gap: 12px;
                            padding: 12px;
                            background: #f9fafb;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                            flex-wrap: wrap;
                        ">
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="provider" value="D" required style="margin-right: 6px;"> Doctor
                            </label>
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="provider" value="M" required style="margin-right: 6px;"> Midwife
                            </label>
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="provider" value="N" required style="margin-right: 6px;"> Nurse
                            </label>
                        </div>
                    </div>

                    <div>
                        <label style="
                            display: block;
                            margin-bottom: 10px;
                            font-weight: 500;
                            color: #374151;
                            font-size: 14px;
                        ">Oxytocin after birth (Y/N)</label>
                        <div style="
                            display: flex;
                            gap: 16px;
                            padding: 12px;
                            background: #f9fafb;
                            border: 1px solid #d1d5db;
                            border-radius: 6px;
                        ">
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="oxytocin_birth" value="Y" required style="margin-right: 6px;"> Yes
                            </label>
                            <label style="
                                display: flex;
                                align-items: center;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                <input type="radio" name="oxytocin_birth" value="N" required style="margin-right: 6px;"> No
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div style="text-align: center; margin-top: 32px;">
                    <button type="submit" style="
                        background: #2563eb;
                        color: white;
                        border: none;
                        padding: 12px 32px;
                        font-size: 16px;
                        font-weight: 500;
                        border-radius: 6px;
                        cursor: pointer;
                    ">Proceed</button>
                </div>
            </form>
        </div>
    </div>
</div>