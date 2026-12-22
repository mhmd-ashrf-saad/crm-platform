@for ($j = 0; $j < 3; $j++)
    <div>
        <!-- Group Container -->
        <div class="flex items-center">
            <!-- Toggle -->
            <div class="shimmer me-1 h-4 w-4"></div>

            <!-- Group Name -->
            <div class="group_node flex max-w-max gap-1.5 py-1.5 pe-1.5">
                <div class="shimmer h-[21px] w-5"></div>

                <div class="shimmer h-[21px] w-5"></div>
                
                <div class="shimmer h-[21px] w-[105px]"></div>
            </div>
        </div>

        <!-- Group Attributes -->
        <div class="ms-11">
            @for ($k = 0; $k < 5; $k++)
                <div class="flex max-w-max gap-1.5 py-1.5 pe-1.5">
                    <div class="shimmer h-[21px] w-5"></div>

                    <div class="shimmer h-[21px] w-5"></div>
                    
                    <div class="shimmer h-[21px] w-[105px]"></div>
                </div>
            @endfor
        </div>
    </div>
@endfor