<!DOCTYPE html>
<html lang="en">
   <head>
    <meta charset="UTF-8"
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homemate</title>
    <link rel="stylesheet" href="style.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
   </head> 

   <body>
    <header>
        <a href="#" class="logo">
        <i class='bx bx-building-house' ></i>
            Home<span>mate</span>
        </a>

        <nav class="navbar">
            <a href="#browse">Browse</a>
            <a href="#add">Add</a>
            <a href="#contact">Help Center</a>
            </nav>

    </header>

 <!--------------------------------------------------------------------------------------------------->
    <section class="layout">
        <div class="info-box">
            <h1><span class="gradient-txt">Welcome to</span></h1>
            <h3><span class="gradient-text">Homemate!</span></h3>
            <p> Looking for your dream home or want to sell and rent out your property with ease? Homemate is here to help! Find the perfect home that suits your needs, lifestyle, and budget on our secure and trusted platform. Sell or rent out your property faster without any hassle. Enjoy seamless property transactions with Homemate!</p>
        <div class="btn-box">
            <button class="btn">Browse</button>
            <button class="btn">Add</button>
        </div>
        </div>

        <div class="bento-grid">
            <div class="col-left">
                <div class="box">
                    <div class="inner-box">
                            <img src="picture1.jpg" alt="">
                    </div>
                    
                    <div class="inner-box">
                            <img src="picture2.jpg" alt="">
                    </div>
                </div>
             
                <div class="box">
                    <div class="inner-box">
                            <img src="picture3.jpg" alt="">
                    </div>
                    
                    <div class="inner-box">
                             <img src="picture4.jpg" alt="">
                    </div>
                </div>
              
                <div class="box">
                    <div class="inner-box">
                            <img src="picture5.jpg" alt="">
                    </div>
                            
                    <div class="inner-box">
                             <img src="picture6.jpg" alt="">
                    </div>
                </div>
            
            </div>

            <div class="col-right">
                <div class="box">
                    <video src="video1.mp4" autoplay muted loop></video>
                </div>
                <div class="box">
                    <video src="video2.mp4" autoplay muted loop></video>
                </div>
            </div>
        </div>
    </section>

<!--------------------------------------------------------------------------------------------------->
    <section id="browse" class="browse-section">
    <h2>Browse</h2>
    
<!-- Filter Dropdown -->
<div class="search-filter-container">
    <div class="search-box">
        <input type="text" id="searchInput" placeholder="Search...">
        <i class='bx bx-search-alt-2'></i>
    </div>
    <select id="filterSelect">
        <option value="all">All</option>
        <option value="option1">Option 1</option>
        <option value="option2">Option 2</option>
    </select>
</div>


    
    <!-- Tabel -->
    <table class="add">
        <thead>
            <tr>
                <th>Category</th>
                <th>Name</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            <tr data-category="category1">
                <td>Category 1</td>
                <td>Item 1</td>
                <td>Item 1 Description</td>
            </tr>
            <tr data-category="category2">
                <td>Category 2</td>
                <td>Item 2</td>
                <td>Item 2 Description</td>
            </tr>
            <tr data-category="category3">
                <td>Category 3</td>
                <td>Item 3</td>
                <td>Item 3 Description</td>
            </tr>
            <tr data-category="category1">
                <td>Category 1</td>
                <td>Item 4</td>
                <td>Item 4 Description</td>
            </tr>
        </tbody>
    </table>
</section>
 <!--------------------------------------------------------------------------------------------------->
    <section class="add" id="add">
        <h2 class="heading">Add</h2>
        <form method ="POST" action= "result.php" enctype="multipart/form-data">
            <table>
                <!-- type -->
                    <tr>
                        <td>Type of House</td>
                        <td><select name="type">
                            <option>House</option>
                            <option>Apartment</option>
                            <option>Flat</option>
                            <option>Bungalow</option>
                            <option>Cottage</option>
                            <option>Villa</option>
                            <option>Mansion</option>
                            <option>Townhouse</option>
                            <option>Others</option>
                        </select>
                        </td>
                    </tr>
                <!-- end type -->

                <!-- size -->
                                <tr>
                    <td>Size of House</td>
                    <td><input type="text" name="size"</td>
                <!-- end size -->

                <!-- floor -->
                <tr>
                        <td>How many floors? </td>
                        <td><select name="floor">
                            <option>1</option>
                            <option>2</option>
                            <option>3</option>
                            <option>4</option>
                            <option>5</option>
                            <option>More than 5</option>
                        </select>
                        </td>
                    </tr>
                <!-- end floor -->

                <!-- room -->
                    <tr>
                        <td>How many rooms? </td>
                        <td><select name="room">
                            <option>1</option>
                            <option>2</option>
                            <option>3</option>
                            <option>4</option>
                            <option>5</option>
                            <option>6</option>
                            <option>7</option>
                            <option>8</option>
                            <option>9</option>
                            <option>10</option>
                            <option>More than 10</option>
                        </select>
                        </td>
                    </tr>
                <!-- end room -->

                <!-- adress -->
                <tr>
                    <td>Adress</td>
                    <td><textarea name="adress"></textarea></td>
                </tr>
                <!-- end adress -->

                <!-- main facility -->
                    <td>Main Feature</td>
                    <td> <input type="checkbox" name="facility_a" value="Living Room">Living Room
                    <input type="checkbox" name="facility_b" value="Bedroom">Bedroom
                    <input type="checkbox" name="facility_c" value="Bathroom">Bathroom
                    <input type="checkbox" name="facility_d" value="Dining Room">Dining Room
                    <input type="checkbox" name="facility_e" value="Kitchen">Kitchen
                    <input type="checkbox" name="facility_f" value="Storage Room">Strorage Room
                    </td>
                <!-- end facility -->

                <!-- facility -->
                 <tr>
                    <td>More Feature</td>
                    <td> <input type="checkbox" name="facility_1" value="Garage">Garage
                    <input type="checkbox" name="facility_2" value="Balcony">Balcony
                    <input type="checkbox" name="facility_3" value="Garden">Garden
                    <input type="checkbox" name="facility_4" value="Swimming Pool">Swimming Pool
                    <input type="checkbox" name="facility_5" value="Gym">Gym
                    <input type="checkbox" name="facility_6" value="Home Theater">Home Theater
                    <input type="checkbox" name="facility_7" value="Walk-in Closet">Walk-in Closet
                    </td>
                 </tr>
                <!-- end facility -->

                <!-- tech -->
                 <tr>
                    <td>Housing Technology</td>
                    <td> <input type="radio" name="tech" value="Smart Home">Smart Home
                    <input type="radio" name="tech" value="Conventional Home">Conventional Home</td>
                 </tr>
                 <!-- end tech -->
                 
                <!-- description -->
                <tr> 
                    <td>House Description</td>
                    <td><textarea name="description"></textarea></td>
                </tr>
                <!-- end description -->

                <!-- photo -->
                <tr>
                <td>Upload Photo</td>
                <td>
                <input type="file" name="photo[]" accept="image/*" multiple>
                <!-- "multiple" jika ingin memperbolehkan beberapa file -->
                </td>
                </tr>
                <!-- end photo -->

                <!-- video -->
                <tr>
                <td>Upload Video</td>
                <td>
                <input type="file" name="video" accept="video/*">
                <!-- Hapus "multiple" jika hanya ingin memperbolehkan satu file -->
                </td>
                </tr>
                <!-- end video -->

              
                <!-- price -->
                <tr>
                    <td>Price</td>
                    <td><input type="text" name="price"</td>
                <!-- end price -->
                </tr>
            </table>
            <button type="submit" name="Submit" value="Submit">Submit</button>
            <button type="reset" name="Reset" value="Reset">Reset</button>
        </form>
    </section>

 <!--------------------------------------------------------------------------------------------------->
    <section class="contact" id="contact">
        <h2 class="heading">Help<span> Center</span></h2>
        <form action="#">
            <div class="input-group">
                <div class="input-box">
                    <input type="text"
                    placeholder="Full Name">
                    <input type="email"
                    placeholder="Email" > 
                 </div>
                
                <div class="input-box">
                    <input type="text"
                    placeholder="Phone Number">
                    <input type="text"
                    placeholder="Subject">
                </div>
            </div>
    
            <div class="input-group-2">
                <textarea name="" id=""
                placeholder="Tell About Your Problem" cols="30" rows="10"></textarea>
                <input type="submit" value="Send Message" class="btn">
            </div>
        
        </form>
    </section>

 <!--------------------------------------------------------------------------------------------------->

    <footer class="footer">
    
            <ul class="list">
                <li>
                    <a href="#add">Add</a>
                </li>
    
                <li>
                    <a href="#browse">Browse</a>
                </li>
    
                <li>
                    <a href="#contact">Help Center</a>
                </li>
            </u1>
    
            <p class="copyright">
                  © Homemate  |  All Right Reserved
            </p>
    </footer>

   </body>
</html>